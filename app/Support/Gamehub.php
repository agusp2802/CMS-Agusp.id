<?php

namespace App\Support;

use App\Models\Game;
use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * Isi game.agusp.id yang diatur dari Admin → Gamehub: tampilan, hitungan kunjungan, dan berkas unggahan.
 * Unggahan ada di storage/app/gamehub dan dilayani nginx sebagai file statis: media/ (klip, logo) dan game/{slug}/.
 */
class Gamehub
{
    public const HOME = 'depan';

    public const TIMEZONE = 'Asia/Jakarta';

    public const MAX_GAME_MB = 64;

    public const MAX_VIDEO_MB = 25;

    public const MAX_CLIPS = 12;

    private const MAX_UNPACKED = 250 * 1024 * 1024;

    private const MAX_FILES = 3000;

    /** Nama folder yang sudah dipakai situsnya sendiri. */
    public const RESERVED = ['depan', 'media', 'klip', 'gambar', 'font', 'hitung', 'index', 'admin'];

    private const GAME_EXT = ['html', 'htm', 'css', 'js', 'mjs', 'json', 'map', 'txt', 'md', 'xml', 'csv', 'wasm', 'data', 'bin', 'pck', 'unityweb', 'symbols', 'mem', 'br', 'gz',
        'png', 'jpg', 'jpeg', 'webp', 'gif', 'svg', 'avif', 'ico', 'bmp', 'ktx2', 'basis', 'dds', 'hdr', 'exr', 'glb', 'gltf', 'obj', 'mtl', 'fbx',
        'mp3', 'ogg', 'oga', 'wav', 'm4a', 'aac', 'opus', 'flac', 'mp4', 'webm', 'woff', 'woff2', 'ttf', 'otf', 'fnt', 'atlas', 'glsl', 'vert', 'frag', 'webmanifest', 'tmx', 'tsx', 'ldtk'];

    public const DEFAULTS = [
        'hero_title' => 'Game rasa Indonesia, main langsung di browser',
        'hero_text' => 'Kebut-kebutan naik becak dari kota ke kota, atau urus sawah warisan Kakek dan tarik gerobaknya ke pasar. Tonton cuplikan tiap game di bawah, pilih satu, langsung main.',
        'hero_button' => 'Pilih game',
        'hero_points' => ['Gratis, tanpa install dan tanpa daftar', 'Bisa di HP, tablet, dan komputer', 'Permainan tersimpan otomatis, bisa dilanjutkan kapan saja'],
        'hero_image' => null,
        'hero_video_on' => true,
        'hero_video' => null,                                   // null = cuplikan bawaan
        'brand' => 'game.agusp.id',
        'title' => 'Game agusp.id: main langsung di browser',
        'description' => 'Main Becak Barbar dan Gerobak Simulator langsung di browser, gratis dan tanpa install. Tonton gameplay-nya, lalu klik untuk bermain.',
        'footer' => 'Gratis, tanpa install. Simpanan permainan ada di browser yang kamu pakai.',
        'color_header' => '#ffc629',
        'color_footer' => '#0f3a4a',
    ];

    public static function options(?Setting $setting = null): array
    {
        return array_merge(self::DEFAULTS, (array) (($setting ?? Setting::current())->gamehub_options ?? []));
    }

    public static function url(string $path = ''): string
    {
        return config('gamehub.url').'/'.ltrim($path, '/');
    }

    public static function dir(string $path = ''): string
    {
        return storage_path('app/gamehub'.($path !== '' ? '/'.$path : ''));
    }

    /** Hitam kecokelatan atau krem, mana yang lebih kontras. */
    public static function textOn(string $hex): string
    {
        [$r, $g, $b] = array_map(function ($c) {
            $c = hexdec($c) / 255;

            return $c <= .03928 ? $c / 12.92 : (($c + .055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));
        $l = .2126 * $r + .7152 * $g + .0722 * $b;

        return 1.0 / ($l + .05) > ($l + .05) / .055 ? '#fff6e6' : '#2b0c12';
    }

    /* ---------- Statistik ---------- */

    public static function today(): Carbon
    {
        return now(self::TIMEZONE)->startOfDay();
    }

    /** Hanya angka per hari yang disimpan: tanpa alamat IP, tanpa cookie. */
    public static function hit(string $page, bool $newVisitor): void
    {
        $visitor = $newVisitor ? 1 : 0;
        DB::table('gamehub_hits')->upsert(
            [['day' => self::today()->toDateString(), 'page' => $page, 'views' => 1, 'visitors' => $visitor]],
            ['day', 'page'],
            ['views' => DB::raw('views + 1'), 'visitors' => DB::raw('visitors + '.$visitor)]
        );
    }

    /** Ringkasan per halaman (hari ini, 7 hari, 30 hari, total) dan angka harian 30 hari terakhir. */
    public static function stats(): array
    {
        $today = self::today();
        $d = fn (int $ago) => $today->copy()->subDays($ago)->toDateString();
        $pages = DB::table('gamehub_hits')->groupBy('page')->selectRaw(
            'page, SUM(views) as total, SUM(visitors) as visitors, SUM(CASE WHEN day = ? THEN views ELSE 0 END) as today, SUM(CASE WHEN day >= ? THEN views ELSE 0 END) as week, SUM(CASE WHEN day >= ? THEN views ELSE 0 END) as month',
            [$d(0), $d(6), $d(29)]
        )->get()->keyBy('page');
        $rows = DB::table('gamehub_hits')->where('day', '>=', $d(29))->get()->groupBy(fn ($r) => substr((string) $r->day, 0, 10));
        $daily = collect(range(29, 0))->map(function ($ago) use ($today, $rows) {
            $day = $today->copy()->subDays($ago);
            $r = $rows->get($day->toDateString(), collect());

            return ['day' => $day, 'visits' => (int) $r->where('page', self::HOME)->sum('views'), 'plays' => (int) $r->where('page', '!=', self::HOME)->sum('views')];
        });

        return ['pages' => $pages, 'daily' => $daily, 'since' => DB::table('gamehub_hits')->min('day')];
    }

    /* ---------- Berkas ---------- */

    /** Simpan gambar (logo atau poster) sebagai WebP baru, jadi isi berkas aslinya tidak pernah ikut tersaji. */
    public static function storeImage(string $bytes, string $folder, int $maxWidth): ?string
    {
        $size = @getimagesizefromstring($bytes);
        if (! $size || $size[0] * $size[1] > 12_000_000 || ! ($src = @imagecreatefromstring($bytes))) {
            return null;
        }
        $w = min($maxWidth, imagesx($src));
        $h = max(1, (int) round(imagesy($src) * $w / imagesx($src)));
        $out = imagecreatetruecolor($w, $h);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagecopyresampled($out, $src, 0, 0, 0, 0, $w, $h, imagesx($src), imagesy($src));
        $path = "media/{$folder}/".Str::lower(Str::random(16)).'.webp';
        File::ensureDirectoryExists(dirname(self::dir($path)));
        imagewebp($out, self::dir($path), 82);

        return $path;
    }

    public static function storeVideo(UploadedFile $file): string
    {
        $path = 'media/klip/'.Str::lower(Str::random(16)).($file->getMimeType() === 'video/webm' ? '.webm' : '.mp4');
        $file->move(dirname(self::dir($path)), basename($path));
        @chmod(self::dir($path), 0644);

        return $path;
    }

    /** Hapus hanya berkas unggahan; klip dan logo bawaan tidak tersentuh. */
    public static function deleteMedia(?string $path): void
    {
        if ($path && preg_match('#^media/(klip|logo)/[a-z0-9]+\.(mp4|webm|webp)$#', $path)) {
            File::delete(self::dir($path));
        }
    }

    public static function hasUpload(Game $game): bool
    {
        return $game->slug && File::isFile(self::dir("game/{$game->slug}/index.html"));
    }

    public static function deleteGame(string $slug): void
    {
        if (preg_match('/^[a-z0-9-]{2,40}$/', $slug)) {
            File::deleteDirectory(self::dir("game/{$slug}"));
        }
    }

    /** Pasang game dari satu file HTML atau ZIP berisi index.html. Versi lama baru diganti setelah yang baru lengkap. */
    public static function installGame(UploadedFile $file, string $slug): void
    {
        $tmp = self::dir('game/.tmp-'.Str::random(10));
        File::ensureDirectoryExists($tmp);
        try {
            if (strtolower($file->getClientOriginalExtension()) === 'zip') {
                self::unzip($file->getRealPath(), $tmp);
            } else {
                File::copy($file->getRealPath(), $tmp.'/index.html');
            }
            $html = (string) File::get($tmp.'/index.html');
            stripos($html, '<') !== false || self::fail('File HTML-nya kosong atau tidak bisa dibaca.');
            File::put($tmp.'/index.html', self::withCounter($html));
        } catch (\Throwable $e) {
            File::deleteDirectory($tmp);
            throw $e;
        }
        @chmod($tmp, 0755);
        self::deleteGame($slug);
        rename($tmp, self::dir("game/{$slug}"));
    }

    /** Sisipkan penghitung kunjungan ke halaman game. */
    public static function withCounter(string $html): string
    {
        if (str_contains($html, '/hitung.js')) {
            return $html;
        }
        $tag = '<script src="/hitung.js" defer></script>';
        foreach (['/<head\b[^>]*>/i', '/<html\b[^>]*>/i', '/<!doctype[^>]*>/i'] as $after) {
            if (preg_match($after, $html, $m, PREG_OFFSET_CAPTURE)) {
                return substr_replace($html, $tag, $m[0][1] + strlen($m[0][0]), 0);
            }
        }

        return $tag.$html;
    }

    private static function unzip(string $source, string $target): void
    {
        $zip = new ZipArchive;
        $zip->open($source) === true || self::fail('File bukan ZIP yang valid.');
        try {
            $zip->numFiles <= self::MAX_FILES || self::fail('ZIP berisi terlalu banyak file (maks. '.self::MAX_FILES.').');
            $names = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string) $zip->getNameIndex($i);
                if (! str_ends_with($name, '/') && ! str_starts_with($name, '__MACOSX/') && ! in_array(basename($name), ['.DS_Store', 'Thumbs.db'], true)) {
                    $names[$i] = $name;
                }
            }
            // ZIP boleh membungkus semuanya dalam satu folder.
            $prefix = '';
            if (! in_array('index.html', $names, true)) {
                $hit = collect($names)->first(fn ($n) => preg_match('#^[^/]+/index\.html$#', $n));
                $hit || self::fail('index.html tidak ditemukan di dalam ZIP.');
                $prefix = dirname($hit).'/';
            }
            $total = 0;
            foreach ($names as $i => $name) {
                if (! str_starts_with($name, $prefix)) {
                    continue;
                }
                $rel = substr($name, strlen($prefix));
                if (preg_match('#(^|/)\.|\\\\|:|[\x00-\x1f]|^/#', $rel) || ! in_array(strtolower(pathinfo($rel, PATHINFO_EXTENSION)), self::GAME_EXT, true)) {
                    self::fail("File ini tidak bisa dipakai di game web: {$rel}");
                }
                File::ensureDirectoryExists(dirname("{$target}/{$rel}"));
                $in = $zip->getStream($zip->getNameIndex($i)) ?: self::fail("File ini tidak bisa dibaca: {$rel}");
                $out = fopen("{$target}/{$rel}", 'wb');
                $total += (int) stream_copy_to_stream($in, $out, self::MAX_UNPACKED - $total + 1);
                fclose($in);
                fclose($out);
                $total <= self::MAX_UNPACKED || self::fail('Isi ZIP terlalu besar setelah dibuka (maks. 250 MB).');
            }
        } finally {
            $zip->close();
        }
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
