<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Tag;
use App\Support\Seo;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Butuh MySQL, lihat catatan di AdminSmokeTest. */
class SeoTest extends TestCase
{
    use DatabaseTransactions;

    private function article(): Article
    {
        return Article::published()->latest('published_at')->firstOrFail();
    }

    public function test_article_has_canonical_and_valid_structured_data(): void
    {
        $a = $this->article();
        $url = route('article.show', $a->slug);
        $html = $this->get($url.'?utm_source=x')->assertOk()->getContent();

        $this->assertStringContainsString('<link rel="canonical" href="'.$url.'">', $html);
        $this->assertSame(1, substr_count($html, 'name="robots"'));
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $types = array_column(json_decode($m[1], true, flags: JSON_THROW_ON_ERROR)['@graph'], '@type');
        $this->assertSame(['Organization', 'BlogPosting', 'BreadcrumbList'], $types);
    }

    public function test_reading_does_not_change_modified_date(): void
    {
        $a = $this->article();
        $this->travel(1)->days();
        $this->get(route('article.show', $a->slug))->assertOk();
        $fresh = $a->fresh();
        $this->assertSame($a->views + 1, $fresh->views);
        $this->assertEquals($a->updated_at, $fresh->updated_at);
    }

    public function test_duplicate_addresses_redirect_permanently(): void
    {
        config(['app.url' => 'http://localhost']);
        $this->get('http://www.localhost/artikel?page=2')->assertStatus(301)->assertRedirect('http://localhost/artikel?page=2');
        $this->get('/tentangkami')->assertStatus(301);
    }

    public function test_thin_pages_are_noindex_and_out_of_range_is_404(): void
    {
        $tag = Tag::create(['name' => 'Kosong Uji', 'slug' => 'kosong-uji']);
        foreach (['/cari?q=laravel', '/tag/'.$tag->slug, '/masuk', '/daftar'] as $url) {
            $this->get($url)->assertOk()->assertSee('content="noindex, follow"', false);
        }
        $this->get('/artikel')->assertOk()->assertSee('index, follow, max-image-preview:large', false);
        $this->get('/artikel?page=999')->assertNotFound();
    }

    public function test_robots_sitemap_and_feed(): void
    {
        $a = $this->article();
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.route('sitemap'))->assertSee('Disallow: /admin');
        foreach (['/sitemap.xml', '/feed'] as $url) {
            $xml = $this->get($url)->assertOk()->getContent();
            $this->assertNotFalse(simplexml_load_string($xml));
            $this->assertStringContainsString(route('article.show', $a->slug), $xml);
        }
        $a->forceFill(['seo_noindex' => true])->save();
        $this->assertStringNotContainsString($a->slug, $this->get('/sitemap.xml')->getContent());
    }

    public function test_verification_code_accepts_full_tag(): void
    {
        $this->assertSame('abc_1', Seo::verificationCode('<meta name="google-site-verification" content="abc_1" />'));
        $this->assertNull(Seo::verificationCode('  '));
    }
}
