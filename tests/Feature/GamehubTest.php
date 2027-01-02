<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\User;
use App\Support\Gamehub;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

/** Butuh MySQL, lihat catatan di AdminSmokeTest. */
class GamehubTest extends TestCase
{
    use DatabaseTransactions;

    private const HUB = 'https://game.agusp.id';

    private array $trash = [];

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('gamehub_hits')->delete();
    }

    protected function tearDown(): void
    {
        Gamehub::deleteGame('uji-gamehub');
        array_map(Gamehub::deleteMedia(...), $this->trash);
        parent::tearDown();
    }

    private function admin(string $role = 'admin'): static
    {
        return $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => true]), 'web');
    }

    private function fields(array $extra = []): array
    {
        return $extra + ['name' => 'Uji Gamehub', 'description' => 'Coba <b>', 'button' => 'Main', 'color_bg' => '#FFEE00', 'color_button' => '#112233'];
    }

    private function zip(array $files): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'uji').'.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);
        foreach ($files as $name => $body) {
            $zip->addFromString($name, $body);
        }
        $zip->close();

        return new UploadedFile($path, 'game.zip', 'application/zip', null, true);
    }

    public function test_home_shows_games_in_order_without_cookies(): void
    {
        $r = $this->get(self::HUB.'/')->assertOk()->assertSeeInOrder(['<h1>', 'pembuka-becak', '<main id="game">', 'Becak Barbar', 'klip/becak-makassar.mp4', 'Gerobak Simulator'], false);
        $this->assertSame([], $r->headers->getCookies());
        $this->get('http://localhost/')->assertOk()->assertDontSee('klip/becak-makassar.mp4', false);
    }

    public function test_hits_are_counted_per_day_and_page(): void
    {
        $this->post(self::HUB.'/hitung', ['bagian' => 'depan', 'baru' => 1])->assertNoContent();
        $this->post(self::HUB.'/hitung', ['bagian' => 'depan', 'baru' => 0]);
        $this->post(self::HUB.'/hitung', ['bagian' => 'becak-barbar', 'baru' => 1]);
        $this->post(self::HUB.'/hitung', ['bagian' => 'tidak-ada']);
        $this->post(self::HUB.'/hitung', ['bagian' => 'depan'], ['User-Agent' => 'Googlebot/2.1']);
        $this->post(self::HUB.'/hitung', ['bagian' => 'depan'], ['Sec-Fetch-Site' => 'cross-site']);
        $s = Gamehub::stats();
        $this->assertEquals([2, 1, 2], [$s['pages']['depan']->total, $s['pages']['depan']->visitors, $s['pages']['depan']->today]);
        $this->assertEquals(1, $s['pages']['becak-barbar']->total);
        $this->assertCount(2, $s['pages']);
        $this->assertSame([2, 1], [$s['daily']->last()['visits'], $s['daily']->last()['plays']]);
        $this->admin()->get('/admin/gamehub')->assertOk()->assertSee('Total kunjungan');
    }

    public function test_only_admin_role_may_open_it(): void
    {
        $this->get('/admin/gamehub')->assertRedirect('/admin/login');
        $this->admin('editor')->get('/admin/gamehub')->assertForbidden();
        $this->admin('editor')->get('/admin')->assertOk()->assertDontSee('/admin/gamehub');
    }

    public function test_appearance_order_and_visibility(): void
    {
        $this->admin();
        $this->put('/admin/gamehub/tampilan', ['hero_title' => 'Halo <u>', 'hero_text' => '', 'hero_button' => 'Lihat', 'hero_points' => ['Poin A', '', ''], 'hero_image' => UploadedFile::fake()->image('h.png', 400, 200), 'brand' => 'Hub <i>', 'title' => 'Judul baru', 'description' => 'Ket', 'footer' => '', 'color_header' => '#ffffff', 'color_footer' => '#000000'])->assertSessionHasNoErrors();
        $this->put('/admin/gamehub/tampilan', ['brand' => 'x', 'title' => 'x', 'description' => 'x', 'color_header' => 'red;}', 'color_footer' => '#000000'])->assertSessionHasErrors('color_header');
        $this->assertFalse(Gamehub::options()['hero_video_on']);
        $image = $this->trash[] = Gamehub::options()['hero_image'];
        $this->get(self::HUB.'/')->assertSeeInOrder(['<h1>Halo &lt;u&gt;</h1>', $image, '<li>Poin A</li></ul>', '<main id="game">'], false)->assertDontSee('pembuka-becak', false)->assertDontSee('Simpanan permainan ada');
        $form = ['hero_title' => 'a', 'hero_button' => 'b', 'brand' => 'Hub <i>', 'title' => 'Judul baru', 'description' => 'Ket', 'color_header' => '#ffffff', 'color_footer' => '#000000'];
        $this->put('/admin/gamehub/tampilan', $form);
        $this->assertSame($image, Gamehub::options()['hero_image']);
        $this->put('/admin/gamehub/tampilan', $form + ['reset_hero_image' => 1]);
        $this->assertFileDoesNotExist(Gamehub::dir($image));
        $clip = tempnam(sys_get_temp_dir(), 'vid');
        copy(base_path('gamehub/situs/klip/gerobak-ternak.mp4'), $clip);
        $this->put('/admin/gamehub/tampilan', $form + ['hero_video_on' => 1, 'hero_video' => new UploadedFile($clip, 'a.mp4', 'video/mp4', null, true)])->assertSessionHasNoErrors();
        $video = $this->trash[] = Gamehub::options()['hero_video'];
        $this->get(self::HUB.'/')->assertSee('src="/'.$video, false)->assertDontSee('klip/cuplikan', false);
        $this->put('/admin/gamehub/tampilan', $form + ['hero_video_on' => 1, 'reset_hero_video' => 1]);
        $this->assertFileDoesNotExist(Gamehub::dir($video));
        $this->get(self::HUB.'/')->assertSee('klip/cuplikan.mp4', false);
        $becak = Game::where('slug', 'becak-barbar')->firstOrFail();
        $this->patch("/admin/gamehub/game/{$becak->id}/geser", ['arah' => 'turun']);
        $this->get(self::HUB.'/')->assertSee('<title>Judul baru</title>', false)->assertSee('Hub &lt;i&gt;', false)->assertSeeInOrder(['id="gerobak-simulator"', 'id="becak-barbar"'], false);
        $this->patch("/admin/gamehub/game/{$becak->id}/tampil");
        $this->get(self::HUB.'/')->assertDontSee('id="becak-barbar"', false);
        $this->delete("/admin/gamehub/game/{$becak->id}")->assertSessionHas('error');
        $this->assertModelExists($becak);
    }

    public function test_game_lifecycle_with_zip_logo_and_clips(): void
    {
        $this->admin();
        $mp4 = fn () => new UploadedFile(base_path('gamehub/situs/klip/gerobak-ternak.mp4'), 'a.mp4', 'video/mp4', null, true);
        $copy = function () use ($mp4) { $t = tempnam(sys_get_temp_dir(), 'vid'); copy($mp4()->getPathname(), $t); return new UploadedFile($t, 'a.mp4', 'video/mp4', null, true); };
        $jpg = 'data:image/jpeg;base64,'.base64_encode(UploadedFile::fake()->image('p.jpg', 1152, 1440)->getContent());

        $this->post('/admin/gamehub/game', $this->fields())->assertSessionHasErrors('file');
        $this->post('/admin/gamehub/game', $this->fields(['slug' => 'media', 'file' => $this->zip(['index.html' => '<p>'])]))->assertSessionHasErrors('slug');
        $this->post('/admin/gamehub/game', $this->fields([
            'file' => $this->zip(['folder/index.html' => '<!doctype html><html><head><title>a</title></head></html>', 'folder/js/a.js' => '1', '__MACOSX/x' => '']),
            'logo' => UploadedFile::fake()->image('l.png', 300, 100),
            'clips' => ['baru1' => ['title' => 'Satu', 'video' => $copy(), 'poster' => $jpg], 'baru2' => ['title' => 'Dua', 'video' => $copy()]],
        ]))->assertSessionHasNoErrors();
        $game = Game::where('slug', 'uji-gamehub')->firstOrFail();
        $this->trash = [$game->logo, ...array_column($game->clips, 'video'), ...array_column($game->clips, 'poster')];
        $this->assertStringContainsString('<head><script src="/hitung.js" defer>', File::get(Gamehub::dir('game/uji-gamehub/index.html')));
        $this->assertFileExists(Gamehub::dir('game/uji-gamehub/js/a.js'));
        $this->assertSame([576, 720], array_slice(getimagesize(Gamehub::dir($game->clips[0]['poster'])), 0, 2));
        $this->get(self::HUB.'/')->assertSee('Coba &lt;b&gt;', false)->assertSee('--latar:#ffee00;--tulisan:#2b0c12', false)->assertSee($game->clips[1]['video'], false);
        $this->get("/admin/gamehub/game/{$game->id}")->assertOk()->assertSee('Satu');

        // Tukar urutan, buang satu video.
        [$a, $b] = $game->clips;
        $this->put("/admin/gamehub/game/{$game->id}", $this->fields(['clips' => [$b['id'] => ['title' => 'Dua b'], $a['id'] => ['title' => 'Satu']]]))->assertSessionHasNoErrors();
        $this->assertSame(['Dua b', 'Satu'], array_column($game->refresh()->clips, 'title'));
        $this->put("/admin/gamehub/game/{$game->id}", $this->fields(['clips' => [$a['id'] => ['title' => 'Satu']]]));
        $this->assertFileDoesNotExist(Gamehub::dir($b['video']));
        $this->assertFileExists(Gamehub::dir($a['video']));

        $this->delete("/admin/gamehub/game/{$game->id}")->assertRedirect('/admin/gamehub');
        $this->assertModelMissing($game);
        $this->assertDirectoryDoesNotExist(Gamehub::dir('game/uji-gamehub'));
        $this->assertFileDoesNotExist(Gamehub::dir($a['video']));
    }

    public function test_unsafe_or_broken_packages_are_rejected(): void
    {
        $this->admin();
        foreach ([['index.html' => '<p>', 'a.php' => 'x'], ['index.html' => '<p>', '../../luar.js' => 'x'], ['index.html' => '<p>', '.htaccess' => 'x'], ['lain.html' => '<p>']] as $files) {
            $this->post('/admin/gamehub/game', $this->fields(['file' => $this->zip($files)]))->assertSessionHasErrors('file');
        }
        $this->post('/admin/gamehub/game', $this->fields(['file' => UploadedFile::fake()->create('a.php', 1)]))->assertSessionHasErrors('file');
        $this->post('/admin/gamehub/game', $this->fields(['file' => $this->zip(['index.html' => '<p>']), 'clips' => ['x' => ['title' => 'a', 'video' => UploadedFile::fake()->createWithContent('a.mp4', '<script>')]]]))->assertSessionHasErrors('clips.x.video');
        $this->assertDatabaseMissing('games', ['slug' => 'uji-gamehub']);
        $this->assertSame([], glob(Gamehub::dir('game/.tmp-*')) ?: []);
    }

    public function test_builtin_game_can_be_replaced_and_restored(): void
    {
        $game = Game::create(['slug' => 'uji-gamehub', 'name' => 'Uji', 'is_builtin' => true, 'clips' => []]);
        $this->admin()->put("/admin/gamehub/game/{$game->id}", $this->fields(['file' => UploadedFile::fake()->createWithContent('a.html', '<canvas>')]))->assertSessionHasNoErrors();
        $this->assertTrue(Gamehub::hasUpload($game));
        $this->delete("/admin/gamehub/game/{$game->id}/unggahan");
        $this->assertFalse(Gamehub::hasUpload($game));
    }
}
