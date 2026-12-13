<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Support\ThemeRepository;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

/**
 * Jalankan dengan database MySQL (perubahan otomatis di-rollback):
 * APP_URL=http://localhost DB_CONNECTION=mysql DB_DATABASE=agusp_db php artisan test
 */
class ThemeUploadTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        // Mulai dari galeri lengkap, apa pun tema yang disembunyikan di situs asli (di-rollback setelah tes).
        \App\Models\Setting::query()->update(['hidden_themes' => null]);
    }

    private array $zips = [];

    protected function tearDown(): void
    {
        foreach (File::glob(ThemeRepository::dir('uji-*')) ?: [] as $dir) {
            File::deleteDirectory($dir);
        }
        foreach ($this->zips as $z) {
            @unlink($z);
        }
        parent::tearDown();
    }

    private function zip(array $files): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'tema').'.zip';
        $this->zips[] = $path;
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);
        foreach ($files as $name => $content) {
            $zip->addFromString($name, is_array($content) ? json_encode($content) : $content);
        }
        $zip->close();

        return new UploadedFile($path, 'tema.zip', 'application/zip', null, true);
    }

    private function meta(array $extra = []): array
    {
        return $extra + ['key' => 'uji-tema', 'name' => 'Tema Uji', 'primary' => '#112233', 'accent' => '#445566',
            'font_body' => 'poppins', 'font_heading' => 'lexend', 'radius' => 'pill', 'layout' => 'store', 'mode' => 'light'];
    }

    public function test_upload_activate_and_render(): void
    {
        $this->actingAs(User::first());
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $this->post('/admin/themes/upload', ['activate' => 1, 'theme_zip' => $this->zip([
            'folder-tema/theme.json' => $this->meta(),
            'folder-tema/style.css' => '.card{background:url(assets/bg.png)}',
            'folder-tema/preview.png' => $png,
            'folder-tema/assets/bg.png' => $png,
            '__MACOSX/._x' => 'junk',
        ])])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('uji-tema', Setting::first()->active_template);
        $this->assertSame('Tema Uji', ThemeRepository::find('uji-tema')['name']);
        $this->get('/admin/themes')->assertOk()->assertSee('Tema Uji')->assertSee('Unggahan');

        $home = $this->get('/')->assertOk()->assertSee('data-theme="uji-tema"', false)
            ->assertSee('--brand:#112233', false)->assertSee('family=poppins', false)->assertSee('lexend', false);
        $this->assertStringContainsString('/tema/uji-tema/style.css', $home->getContent());

        $css = $this->get('/tema/uji-tema/style.css')->assertOk()->assertHeader('Content-Type', 'text/css; charset=UTF-8')->getContent();
        $this->assertStringContainsString('/tema/uji-tema/file/assets/bg.png', $css);
        $this->get('/tema/uji-tema/file/preview.png')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/tema/uji-tema/file/assets/bg.png')->assertOk();
        $this->get('/tema/uji-tema/file/theme.json')->assertNotFound();
        $this->get('/tema/uji-tema/file/assets/../theme.json')->assertNotFound();

        // Tema aktif tidak bisa dihapus
        $this->delete('/admin/themes/uji-tema')->assertSessionHas('error');
        // Unggah ulang key sama = perbarui
        $this->post('/admin/themes/upload', ['theme_zip' => $this->zip(['theme.json' => $this->meta(['name' => 'Tema Uji v2'])])])->assertSessionHasNoErrors();
        $this->assertSame('Tema Uji v2', ThemeRepository::find('uji-tema')['name']);
        // Custom CSS + ekspor
        $this->put('/admin/themes', ['primary' => '#112233', 'accent' => '#445566', 'font_body' => 'poppins', 'font_heading' => 'lexend',
            'radius' => 'pill', 'layout' => 'store', 'mode' => 'light', 'sections' => ['latest'], 'custom_css' => '.x-uji{color:red}'])->assertSessionHasNoErrors();
        $this->assertStringContainsString('.x-uji{color:red}', $this->get('/tema/uji-tema/style.css')->getContent());
        $this->get('/admin/themes/export')->assertOk()->assertDownload();

        // Ganti ke tema lain lalu hapus
        $this->post('/admin/themes/activate', ['theme' => 'ocean'])->assertRedirect();
        $this->delete('/admin/themes/uji-tema')->assertSessionHas('success');
        $this->assertNull(ThemeRepository::find('uji-tema'));
        $this->assertDirectoryDoesNotExist(ThemeRepository::dir('uji-tema'));
    }

    public function test_rejects_unsafe_or_invalid_packages(): void
    {
        $this->actingAs(User::first());
        $cases = [
            'php' => ['theme.json' => $this->meta(), 'functions.php' => '<?php echo 1;'],
            'blade' => ['theme.json' => $this->meta(), 'assets/x.blade.php' => 'x'],
            'js' => ['theme.json' => $this->meta(), 'assets/app.js' => 'alert(1)'],
            'traversal' => ['theme.json' => $this->meta(), 'assets/../../evil.css' => 'x'],
            'no json' => ['style.css' => 'x'],
            'bad color' => ['theme.json' => $this->meta(['primary' => 'red'])],
            'bad layout' => ['theme.json' => $this->meta(['layout' => 'foo'])],
            'builtin key' => ['theme.json' => $this->meta(['key' => 'prism'])],
            'no name' => ['theme.json' => $this->meta(['name' => ''])],
            'broken json' => ['theme.json' => '{oops'],
        ];
        foreach ($cases as $label => $files) {
            $this->post('/admin/themes/upload', ['theme_zip' => $this->zip($files)])->assertSessionHasErrors('theme_zip', null, 'default');
            $this->assertNull(ThemeRepository::find('uji-tema'), "Kasus {$label} seharusnya ditolak");
        }
        $this->assertFileDoesNotExist(storage_path('evil.css'));

        $notZip = UploadedFile::fake()->create('tema.zip', 10, 'application/zip');
        $this->post('/admin/themes/upload', ['theme_zip' => $notZip])->assertSessionHasErrors('theme_zip');
        $this->assertEmpty(File::glob(ThemeRepository::dir('.tmp-*')) ?: []);
    }

    public function test_all_builtin_themes_and_sample(): void
    {
        $this->actingAs(User::first());
        $this->assertGreaterThanOrEqual(11, count(config('themes.themes')));
        foreach (array_keys(config('themes.themes')) as $key) {
            $this->post('/admin/themes/activate', ['theme' => $key])->assertSessionHasNoErrors();
            $this->get('/')->assertOk()->assertSee('data-theme="'.$key.'"', false);
            $this->get('/produk')->assertOk();
        }
        $res = $this->get('/admin/themes/sample')->assertOk()->assertDownload('contoh-tema-neon.zip');

        // Contoh paket bisa langsung dipasang
        $file = $res->baseResponse->getFile()->getPathname();
        $copy = tempnam(sys_get_temp_dir(), 'neon').'.zip';
        copy($file, $copy);
        $this->zips[] = $copy;
        $this->post('/admin/themes/upload', ['theme_zip' => new UploadedFile($copy, 'neon.zip', 'application/zip', null, true)])->assertSessionHasNoErrors();
        $this->assertSame('Neon', ThemeRepository::find('neon')['name']);
        File::deleteDirectory(ThemeRepository::dir('neon'));
    }
}
