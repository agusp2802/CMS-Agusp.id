<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Jalankan dengan database MySQL (perubahan otomatis di-rollback):
 * APP_URL=http://localhost DB_CONNECTION=mysql DB_DATABASE=agusp_db php artisan test
 */
class AdminSmokeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/login')->assertOk()->assertSee('Selamat datang');
    }

    public function test_admin_pages_render(): void
    {
        $this->actingAs(User::first());
        $article = Article::first();
        foreach (['/admin', '/admin/articles', '/admin/articles?status=trash', '/admin/articles/create',
            '/admin/articles/'.$article->slug.'/edit', '/admin/pages', '/admin/pages/create', '/admin/pages/1/edit',
            '/admin/categories', '/admin/tags', '/admin/comments', '/admin/comments?filter=all',
            '/admin/settings', '/admin/profil'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_article_crud_flow(): void
    {
        Storage::fake('public');
        $this->actingAs(User::first());

        $this->post('/admin/articles', [
            'title' => 'Artikel Uji Coba', 'category_id' => Category::first()->id,
            'body' => '<p>Halo dunia</p>', 'status' => 'published', 'tags' => 'laravel, tag-baru-uji',
            'featured_image' => UploadedFile::fake()->image('cover.jpg'),
        ])->assertRedirect();

        $a = Article::where('slug', 'artikel-uji-coba')->firstOrFail();
        $this->assertNotNull($a->published_at);
        $this->assertCount(2, $a->tags);
        Storage::disk('public')->assertExists($a->featured_image);
        $this->get('/artikel/artikel-uji-coba')->assertOk()->assertSee('Halo dunia', false);

        $this->put('/admin/articles/'.$a->slug, [
            'title' => 'Artikel Uji Coba', 'category_id' => $a->category_id, 'body' => '<p>Isi baru</p>', 'status' => 'draft',
        ])->assertRedirect();
        $this->get('/artikel/artikel-uji-coba')->assertNotFound();

        $this->delete('/admin/articles/'.$a->slug)->assertRedirect();
        $this->assertSoftDeleted($a);
        $this->post('/admin/articles/'.$a->id.'/restore')->assertRedirect();
        $this->assertNotSoftDeleted($a);
    }

    public function test_comment_moderation_and_settings(): void
    {
        $this->actingAs(User::first());
        $c = Comment::create(['article_id' => Article::first()->id, 'name' => 'Uji', 'email' => 'u@example.test', 'body' => 'tes', 'is_approved' => false]);
        $this->patch("/admin/comments/{$c->id}/approve")->assertRedirect();
        $this->assertTrue($c->fresh()->is_approved);
        $this->post("/admin/comments/{$c->id}/reply", ['body' => 'balasan'])->assertRedirect();

        $this->put('/admin/settings', ['site_name' => 'agusp.id', 'site_tagline' => 'Tagline uji', 'manual_transfer_enabled' => 1])->assertRedirect();
        $this->get('/')->assertSee('Tagline uji');

        $this->post('/admin/categories', ['name' => 'Kategori Uji', 'color' => '#123456'])->assertRedirect();
        $this->get('/kategori/kategori-uji')->assertOk();
    }
}
