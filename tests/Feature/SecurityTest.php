<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use App\Support\Html;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_html_sanitizer_strips_scripts_and_handlers(): void
    {
        $out = Html::clean('<p>Aman</p><script>alert(1)</script><img src=x onerror=alert(1)><a href="java&#x09;script:alert(1)">x</a><iframe src="https://evil.test"></iframe><svg onload=alert(1)></svg>');
        $this->assertStringContainsString('<p>Aman</p>', $out);
        foreach (['<script', 'onerror', 'javascript', 'evil.test', '<svg'] as $bad) {
            $this->assertStringNotContainsStringIgnoringCase($bad, $out);
        }
        $this->assertStringContainsString('youtube.com/embed/x', Html::clean('<iframe src="https://www.youtube.com/embed/x"></iframe>'));
    }

    public function test_article_body_is_sanitized_on_render(): void
    {
        $article = Article::published()->firstOrFail();
        $article->forceFill(['body' => $article->body.'<script>alert("xss")</script><p onclick="x()">klik</p>'])->saveQuietly();
        $this->get(route('article.show', $article->slug))->assertOk()
            ->assertDontSee('alert("xss")', false)->assertDontSee('onclick="x()"', false)->assertSee('klik');
    }

    public function test_security_headers_present(): void
    {
        $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->get('/admin/login')->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_changing_email_requires_current_password(): void
    {
        $user = User::first();
        $this->actingAs($user)->put('/admin/profil', ['name' => $user->name, 'email' => 'lain@agusp.test'])
            ->assertSessionHasErrors('current_password');
        $this->assertNotSame('lain@agusp.test', $user->fresh()->email);
        $this->put('/admin/profil', ['name' => $user->name, 'email' => $user->email])->assertSessionHasNoErrors();
    }

    public function test_announcement_url_rejects_javascript(): void
    {
        $this->actingAs(User::first())->put('/admin/themes', [
            'primary' => '#123456', 'accent' => '#abcdef', 'font_body' => 'inter', 'font_heading' => 'inter',
            'radius' => 'soft', 'layout' => 'magazine', 'mode' => 'light', 'announcement_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('announcement_url');
    }

    public function test_guest_cannot_reach_admin_or_foreign_orders(): void
    {
        $this->get('/admin/themes')->assertRedirect(route('admin.login'));
        $this->post('/admin/themes/activate', ['theme' => 'prism'])->assertRedirect(route('admin.login'));
        $this->get('/pesanan/INV-000000-XXXXX?t=salah')->assertNotFound();
        $this->get('/unduh/token-salah')->assertNotFound();
    }
}
