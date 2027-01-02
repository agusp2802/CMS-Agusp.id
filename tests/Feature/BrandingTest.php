<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use DatabaseTransactions;

    private function save(array $extra = [])
    {
        return $this->actingAs(User::first(), 'web')->put('/admin/settings', ['site_name' => 'agusp.id', 'manual_transfer_enabled' => 1] + $extra);
    }

    public function test_upload_logo_dark_logo_and_favicon(): void
    {
        Storage::fake('public');
        $this->get('/')->assertSee('favicon.ico', false);

        $this->save([
            'logo' => UploadedFile::fake()->image('logo.png', 1400, 320),
            'logo_dark' => UploadedFile::fake()->image('logo-putih.png', 700, 160),
            'favicon' => UploadedFile::fake()->image('ikon.png', 600, 400),
        ])->assertSessionHasNoErrors();

        $s = Setting::query()->first();
        Storage::disk('public')->assertExists([$s->logo_path, $s->logo_dark_path]);
        foreach ([512, 192, 180, 32] as $size) {
            Storage::disk('public')->assertExists("{$s->favicon_path}-{$size}.png");
            $this->assertSame([$size, $size], array_slice(getimagesizefromstring(Storage::disk('public')->get("{$s->favicon_path}-{$size}.png")), 0, 2));
        }
        $this->assertSame(1200, getimagesizefromstring(Storage::disk('public')->get($s->logo_path))[0]);

        $home = $this->get('/')->assertOk()->assertSee($s->logo_path, false)->assertSee($s->logo_dark_path, false)
            ->assertSee($s->favicon_path.'-32.png', false)->assertSee($s->favicon_path.'-512.png', false);
        $this->assertStringNotContainsString('favicon.ico', $home->getContent());

        // Ganti logo: berkas lama dihapus. Hapus ikon: kembali ke bawaan.
        $old = $s->logo_path;
        $this->save(['logo' => UploadedFile::fake()->image('baru.jpg', 800, 200), 'remove_favicon' => 1])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertMissing("{$s->favicon_path}-32.png");
        $this->assertNull(Setting::query()->first()->favicon_path);
        $this->get('/')->assertSee('favicon.ico', false);
    }

    public function test_rejects_svg_and_tiny_icon(): void
    {
        Storage::fake('public');
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->save(['logo' => $svg])->assertSessionHasErrors('logo');
        $this->save(['favicon' => UploadedFile::fake()->image('kecil.png', 32, 32)])->assertSessionHasErrors('favicon');
        $this->assertNull(Setting::query()->first()->logo_path);
    }
}
