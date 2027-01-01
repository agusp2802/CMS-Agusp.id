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
    }

    private function save(array $values)
    {
        return $this->put('/admin/iklan', $values + [
            'adsense_client' => self::ID, 'adsense_units_enabled' => 1, 'adsense_article_enabled' => 1,
            'adsense_end_enabled' => 1, 'adsense_article_position' => 3,
        ]);
    }

    private function snippet(string $client, string $slot): string
    {
        return '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client='.$client.'"></script>'
            .'<ins class="adsbygoogle" data-ad-client="'.$client.'" data-ad-slot="'.$slot.'"></ins><script>(adsbygoogle = window.adsbygoogle || []).push({});</script>';
    }

    public function test_ads_page_saves_only_the_slot_number(): void
    {
        $this->configure([]);
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        $this->get('/admin/iklan')->assertOk()->assertSee('Belum diisi');
        $this->save(['adsense_client' => 'pub-1234567890123456', 'adsense_slot_article' => $this->snippet(self::ID, '1111111111'), 'adsense_slot_end' => '2222222222'])
            ->assertRedirect('/admin/iklan')->assertSessionHasNoErrors();
        $s = Setting::first();
        $this->assertSame([self::ID, '1111111111', '2222222222'], [$s->adsense_client, $s->adsense_slot_article, $s->adsense_slot_end]);
        $this->assertDatabaseHas('audit_logs', ['module' => 'ads', 'action' => 'update']);
        $this->get('/admin/iklan')->assertOk()->assertSee('Aktif · slot 1111111111')->assertDontSee('googlesyndication', false);
    }

    public function test_ads_page_rejects_bad_input(): void
    {
        $this->configure(['adsense_client' => self::ID, 'adsense_slot_article' => '1111111111']);
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        $this->save(['adsense_client' => 'salah'])->assertSessionHasErrors('adsense_client');
        $this->save(['adsense_slot_article' => '<script>alert(1)</script>'])->assertSessionHasErrors('adsense_slot_article');
        $this->save(['adsense_slot_end' => $this->snippet('ca-pub-9999999999999999', '3333333333')])->assertSessionHasErrors('adsense_slot_end');
        $this->save(['adsense_client' => '', 'adsense_slot_article' => $this->snippet(self::ID, '3333333333')])->assertSessionHasErrors('adsense_slot_article');
        $this->save(['adsense_article_position' => 11])->assertSessionHasErrors('adsense_article_position');
        $s = Setting::first();
        $this->assertSame([self::ID, '1111111111', null], [$s->adsense_client, $s->adsense_slot_article, $s->adsense_slot_end]);
    }

    public function test_switches_hide_units_but_keep_verification(): void
    {
        $this->configure([]);
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        $url = '/artikel/'.$this->article()->slug;
        $slots = ['adsense_slot_article' => '1111111111', 'adsense_slot_end' => '2222222222'];

        $this->save($slots + ['adsense_article_enabled' => 0])->assertSessionHasNoErrors();
        $this->get($url)->assertOk()->assertDontSee('1111111111')->assertSee('data-ad-slot="2222222222"', false);

        $this->save($slots + ['adsense_end_enabled' => 0])->assertSessionHasNoErrors();
        $this->get($url)->assertOk()->assertSee('data-ad-slot="1111111111"', false)->assertDontSee('2222222222');

        $this->save($slots + ['adsense_units_enabled' => 0])->assertSessionHasNoErrors();
        $this->get($url)->assertOk()->assertDontSee('data-ad-slot', false)->assertSee('adsbygoogle.js?client='.self::ID, false);
        $this->get('/ads.txt')->assertOk();
        $this->get('/privasi')->assertOk()->assertSee('AdSense');
        $this->assertSame('1111111111', Setting::first()->adsense_slot_article);
    }

    public function test_position_can_be_changed(): void
    {
        $this->configure([]);
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        // Artikel uji punya 8 paragraf: posisi 10 mundur ke sebelum paragraf terakhir.
        foreach ([1 => 1, 5 => 5, 10 => 7] as $position => $after) {
            $this->save(['adsense_slot_article' => '1111111111', 'adsense_article_position' => $position])->assertSessionHasNoErrors();
            $html = $this->get('/artikel/'.$this->article()->slug)->assertOk()->getContent();
            $ad = strpos($html, 'data-ad-slot="1111111111"');
            $this->assertGreaterThan(strpos($html, "<p>Paragraf {$after}</p>"), $ad);
            $this->assertLessThan(strpos($html, '<p>Paragraf '.($after + 1).'</p>'), $ad);
        }
    }

    public function test_saving_settings_keeps_ad_values(): void
    {
        $this->configure(['adsense_client' => self::ID, 'adsense_slot_article' => '1111111111', 'adsense_article_position' => 5]);
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        $this->put('/admin/settings', ['site_name' => 'agusp.id', 'manual_transfer_enabled' => 1, 'adsense_client' => '', 'adsense_slot_article' => ''])->assertSessionHasNoErrors();
        $s = Setting::first();
        $this->assertSame([self::ID, '1111111111', 5, true], [$s->adsense_client, $s->adsense_slot_article, $s->adsense_article_position, $s->adsense_units_enabled]);
        $this->get('/admin/settings')->assertOk()->assertSee(route('admin.ads'), false)->assertDontSee('name="adsense_client"', false);
    }

    public function test_only_admin_role_can_open_or_change_ads(): void
    {
        $this->get('/admin/iklan')->assertRedirect(route('admin.login'));
        $this->configure(['adsense_client' => self::ID]);
        $editor = User::where('role', 'admin')->firstOrFail();
        $editor->forceFill(['role' => 'editor', 'is_active' => true])->save();
        $this->actingAs($editor);
        $this->get('/admin/iklan')->assertForbidden();
        $this->save(['adsense_client' => ''])->assertForbidden();
        $this->assertSame(self::ID, Setting::first()->adsense_client);
        $this->get('/admin/settings')->assertOk()->assertDontSee(route('admin.ads'), false);
    }
}
