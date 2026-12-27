<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AutomationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function token(): string
    {
        $this->actingAs(User::where('role', 'admin')->first(), 'web')
            ->post('/admin/settings/token-otomatisasi')->assertRedirect();
        $token = session('automation_token');
        $this->app['auth']->guard('web')->logout();

        return $token;
    }

    private function draft(array $override = []): array
    {
        return $override + [
            'judul' => 'Uji Otomatisasi Konten XYZ', 'kategori' => Category::first()->slug, 'ringkasan' => 'Ringkasan uji.',
            'isi_html' => '<p>'.str_repeat('Kalimat uji. ', 60).'</p><script>alert(9)</script>', 'tag' => ['uji-otomatis', 'Uji Otomatis'],
            'sumber' => [['judul' => 'BPS <b>', 'url' => 'https://www.bps.go.id/a'], ['judul' => 'BI', 'url' => 'https://www.bi.go.id/b']],
        ];
    }

    public function test_api_requires_token(): void
    {
        $this->get('/api/otomasi/konteks')->assertUnauthorized();
        $token = $this->token();
        $this->withToken('salah')->get('/api/otomasi/konteks')->assertUnauthorized();
        $this->withToken($token)->get('/api/otomasi/konteks')->assertOk()->assertJsonStructure(['kategori' => [['nama', 'slug']], 'judul']);
    }

    public function test_draft_is_hidden_until_publish_command(): void
    {
        $this->withToken($this->token());
        $r = $this->post('/api/otomasi/draf', $this->draft() + ['status' => 'published'])->assertCreated()->json();
        $a = Article::findOrFail($r['id']);
        $this->assertSame('draft', $a->status);
        $this->assertStringNotContainsString('<script', $a->body);
        $this->assertStringContainsString('BPS &lt;b&gt;', $a->body);
        $this->assertCount(1, $a->tags);

        $this->get('/artikel/'.$a->slug)->assertNotFound();
        $this->get('/pratinjau/'.$a->id)->assertForbidden();
        $this->get($r['pratinjau'])->assertOk()->assertSee('belum terbit')->assertSee('noindex', false)->assertDontSee('Tinggalkan komentar');
        $this->assertNull($a->fresh()->published_at);
        $this->get('/api/otomasi/draf')->assertOk()->assertJsonFragment(['id' => $a->id]);

        $this->post("/api/otomasi/draf/{$a->id}/terbit")->assertOk()->assertJson(['sudah_terbit_sebelumnya' => false]);
        $this->get('/artikel/'.$a->slug)->assertOk();
        $this->post("/api/otomasi/draf/{$a->id}/terbit")->assertOk()->assertJson(['sudah_terbit_sebelumnya' => true]);
        $this->post("/api/otomasi/draf/{$a->id}/tolak")->assertConflict();
    }

    public function test_reject_and_foreign_articles(): void
    {
        $this->withToken($this->token());
        $id = $this->post('/api/otomasi/draf', $this->draft())->json('id');
        $this->post("/api/otomasi/draf/{$id}/tolak")->assertOk();
        $this->assertSoftDeleted('articles', ['id' => $id]);
        $this->post("/api/otomasi/draf/{$id}/terbit")->assertNotFound()->assertJsonStructure(['message']);

        // Artikel yang ditulis lewat admin tidak bisa disentuh token ini.
        $manual = Article::whereNull('source')->firstOrFail();
        $this->post("/api/otomasi/draf/{$manual->id}/tolak")->assertNotFound();
    }

    public function test_draft_needs_two_sources(): void
    {
        $this->withToken($this->token());
        $this->post('/api/otomasi/draf', $this->draft(['sumber' => [['judul' => 'Satu', 'url' => 'https://a.test/1']]]))
            ->assertUnprocessable()->assertJsonValidationErrors('sumber');
    }

    public function test_draft_gets_cover_image(): void
    {
        $this->withToken($this->token());
        foreach ([['besar' => 'UMP 2027', 'kecil' => 'Berlaku 1 Januari 🎉'], []] as $sampul) {
            $r = $this->post('/api/otomasi/draf', $this->draft(['sampul' => $sampul]))->assertCreated()->json();
            $path = Article::findOrFail($r['id'])->featured_image;
            Storage::disk('public')->assertExists($path);
            $this->assertSame([1200, 675], array_slice(getimagesizefromstring(Storage::disk('public')->get($path)), 0, 2));
            $this->assertStringEndsWith($path, $r['gambar']);
        }
    }
}
