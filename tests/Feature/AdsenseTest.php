<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Setting;
use App\Models\User;
use App\Support\Adsense;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Butuh MySQL, lihat catatan di AdminSmokeTest. */
class AdsenseTest extends TestCase
{
    use DatabaseTransactions;

    private const ID = 'ca-pub-1234567890123456';

    private function configure(array $values): void
    {
        Setting::query()->firstOrFail()->forceFill($values + ['adsense_client' => null, 'adsense_slot_article' => null, 'adsense_slot_end' => null])->save();
    }

    private function article(int $paragraphs = 8): Article
    {
        $a = Article::published()->latest('published_at')->firstOrFail();
        $a->forceFill(['seo_noindex' => false, 'body' => implode('', array_map(fn ($i) => "<p>Paragraf {$i}</p>", range(1, $paragraphs)))])->save();

        return $a;
    }

    public function test_nothing_is_loaded_without_publisher_id(): void
    {
        $this->configure(['adsense_slot_article' => '1234567890']);
        $this->get('/artikel/'.$this->article()->slug)->assertOk()->assertDontSee('adsbygoogle', false)->assertDontSee('google-adsense-account', false);
        $this->get('/ads.txt')->assertNotFound();
        $this->get('/privasi')->assertOk()->assertDontSee('AdSense');
    }

    public function test_ads_txt_script_and_privacy_section(): void
    {
        $this->configure(['adsense_client' => self::ID]);
        $this->assertSame("google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0\n", $this->get('/ads.txt')->assertOk()->getContent());
        foreach (['/', '/artikel', '/artikel/'.$this->article()->slug] as $url) {
            $this->get($url)->assertOk()->assertSee('adsbygoogle.js?client='.self::ID, false);
        }
        foreach (['/cari?q=a', '/masuk', '/produk', '/kontak'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('adsbygoogle.js', false);
        }
        $this->get('/privasi')->assertOk()->assertSee('AdSense')->assertSee('aboutads.info');
    }

    public function test_ad_units_are_placed_in_article(): void
    {
        $this->configure(['adsense_client' => self::ID, 'adsense_slot_article' => '1111111111', 'adsense_slot_end' => '2222222222']);
        $html = $this->get('/artikel/'.$this->article()->slug)->assertOk()->getContent();
        $this->assertGreaterThan(strpos($html, 'Paragraf 3'), strpos($html, 'data-ad-slot="1111111111"'));
        $this->assertLessThan(strpos($html, 'Paragraf 4'), strpos($html, 'data-ad-slot="1111111111"'));
        $this->assertGreaterThan(strpos($html, 'Paragraf 8'), strpos($html, 'data-ad-slot="2222222222"'));

        $short = $this->get('/artikel/'.$this->article(4)->slug)->getContent();
        $this->assertStringNotContainsString('1111111111', $short);
    }

    public function test_insert_ignores_nested_paragraphs_and_keeps_text(): void
    {
        $html = '<blockquote><p>a</p><p>b</p><p>c</p></blockquote>'.str_repeat('<p>é &amp; ü</p>', 6);
        $out = Adsense::insert($html, '[IKLAN]');
        $this->assertSame($html, str_replace('[IKLAN]', '', html_entity_decode($out) === $out ? $out : str_replace(['&eacute;', '&uuml;'], ['é', 'ü'], $out)));
        $this->assertSame(3, substr_count(strstr($out, '[IKLAN]'), '<p>'));
    }

    public function test_settings_accept_code_snippets_and_reject_garbage(): void
    {
        $this->assertSame(self::ID, Adsense::clientId('pub-1234567890123456'));
        $this->assertSame(self::ID, Adsense::clientId('<script async src="https://x/adsbygoogle.js?client='.self::ID.'"></script>'));
        $this->assertNull(Adsense::clientId('pub-123'));
        $this->assertSame('1234567890', Adsense::slotId('<ins data-ad-slot="1234567890"></ins>'));

        $this->actingAs(User::first());
        $form = ['site_name' => 'agusp.id', 'manual_transfer_enabled' => 1];
        $this->put('/admin/settings', $form + ['adsense_client' => 'salah'])->assertSessionHasErrors('adsense_client');
        $this->put('/admin/settings', $form + ['adsense_client' => 'pub-1234567890123456'])->assertSessionHasNoErrors();
        $this->assertSame(self::ID, Setting::first()->adsense_client);
        $this->get('/admin/settings')->assertOk()->assertSee(self::ID);
    }
}
