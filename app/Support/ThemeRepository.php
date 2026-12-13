<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * Sumber daftar tema: tema bawaan (config/themes.php) + tema yang diunggah
 * (storage/app/themes/{key}/theme.json). Paket tema hanya boleh berisi data,
 * CSS, gambar, dan font — tidak ada PHP/Blade, jadi aman dipasang dari admin.
 */
class ThemeRepository
{
    public const MAX_ZIP_BYTES = 10 * 1024 * 1024;      // 10 MB terkompresi
    public const MAX_TOTAL_BYTES = 30 * 1024 * 1024;    // 30 MB setelah diekstrak
    public const MAX_FILES = 80;
    public const ASSET_EXT = ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg', 'woff', 'woff2', 'ttf', 'otf', 'css'];

    public static function dir(?string $key = null): string
    {
        return storage_path('app/themes'.($key ? '/'.$key : ''));
    }

    /** @return array<string, array> */
    public static function all(): array
    {
        $themes = collect(config('themes.themes'))->map(fn ($t) => $t + ['builtin' => true])->all();

        foreach (File::glob(self::dir('*').'/theme.json') ?: [] as $json) {
            $key = basename(dirname($json));
            if (isset($themes[$key]) || ! preg_match('/^[a-z0-9-]{2,40}$/', $key)) {
                continue;
            }
            $data = json_decode((string) File::get($json), true);
            if (is_array($data)) {
                $themes[$key] = self::normalize($data) + ['builtin' => false, 'key' => $key];
            }
        }

        return $themes;
    }

    /** Tema yang tampil di galeri admin: semua tema, kecuali tema bawaan yang sudah dihapus (disembunyikan). */
    public static function visible(?\App\Models\Setting $setting = null): array
    {
        $hidden = (array) (($setting ?? \App\Models\Setting::current())->hidden_themes ?? []);

        return array_diff_key(self::all(), array_flip($hidden));
    }

    public static function find(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    public static function exists(string $key): bool
    {
        return self::find($key) !== null;
    }

    public static function hasFile(string $key, string $path): bool
    {
        return ! (self::find($key)['builtin'] ?? true) && File::isFile(self::dir($key).'/'.$path);
    }

    public static function previewPath(string $key): ?string
    {
        foreach (['png', 'jpg', 'jpeg', 'webp'] as $ext) {
            if (self::hasFile($key, "preview.$ext")) {
                return "preview.$ext";
            }
        }

        return null;
    }

    /** Pasang paket ZIP. Mengembalikan key tema. */
    public static function install(UploadedFile $file): string
    {
        $fail = fn (string $msg) => throw ValidationException::withMessages(['theme_zip' => $msg]);

        if ($file->getSize() > self::MAX_ZIP_BYTES) {
            $fail('Ukuran paket maksimal 10 MB.');
        }
        $zip = new ZipArchive;
        if ($zip->open($file->getRealPath()) !== true) {
            $fail('File bukan ZIP yang valid.');
        }

        try {
            if ($zip->numFiles > self::MAX_FILES) {
                $fail('Paket berisi terlalu banyak file (maks. '.self::MAX_FILES.').');
            }

            // Dukung ZIP yang membungkus semuanya dalam satu folder (mis. "tema-saya/theme.json").
            $names = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $names[$i] = (string) $zip->getNameIndex($i);
            }
            $prefix = '';
            if (! in_array('theme.json', $names, true)) {
                $hit = collect($names)->first(fn ($n) => preg_match('#^[^/]+/theme\.json$#', $n));
                $hit ?: $fail('theme.json tidak ditemukan di dalam paket.');
                $prefix = dirname($hit).'/';
            }

            $files = [];
            $total = 0;
            foreach ($names as $i => $name) {
                if (str_starts_with($name, '__MACOSX/') || str_ends_with($name, '/') || basename($name) === '.DS_Store') {
                    continue;
                }
                if ($prefix !== '' && ! str_starts_with($name, $prefix)) {
                    $fail("File di luar folder tema: {$name}");
                }
                $rel = substr($name, strlen($prefix));
                if (! self::allowedPath($rel)) {
                    $fail("File tidak diizinkan dalam paket tema: {$rel}. Hanya theme.json, style.css, preview.(png|jpg|webp) dan assets/ (gambar, font, css).");
                }
                $stat = $zip->statIndex($i);
                $total += (int) ($stat['size'] ?? 0);
                if ($total > self::MAX_TOTAL_BYTES) {
                    $fail('Isi paket terlalu besar setelah diekstrak (maks. 30 MB).');
                }
                $files[$rel] = $i;
            }

            $meta = json_decode((string) $zip->getFromIndex($files['theme.json']), true);
            is_array($meta) || $fail('theme.json tidak bisa dibaca (format JSON tidak valid).');
            $theme = self::validateMeta($meta, $fail);

            $key = Str::slug($meta['key'] ?? $theme['name']);
            preg_match('/^[a-z0-9-]{2,40}$/', $key) || $fail('Key tema harus 2–40 karakter huruf kecil, angka, atau tanda hubung.');
            isset(config('themes.themes')[$key]) && $fail("Key “{$key}” dipakai tema bawaan. Ganti “key” di theme.json.");

            // Ekstrak ke folder sementara dulu, baru dipindahkan (atomik).
            $tmp = self::dir('.tmp-'.Str::random(8));
            File::ensureDirectoryExists($tmp);
            foreach ($files as $rel => $i) {
                File::ensureDirectoryExists(dirname($tmp.'/'.$rel));
                $content = $rel === 'theme.json'
                    ? json_encode($theme + ['key' => $key], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    : (string) $zip->getFromIndex($i);
                File::put($tmp.'/'.$rel, $content);
            }
        } finally {
            $zip->close();
        }

        File::deleteDirectory(self::dir($key));
        File::moveDirectory($tmp, self::dir($key));

        return $key;
    }

    public static function delete(string $key): void
    {
        if (preg_match('/^[a-z0-9-]{2,40}$/', $key) && ! isset(config('themes.themes')[$key])) {
            File::deleteDirectory(self::dir($key));
        }
    }

    /** Buat paket ZIP dari tema + kustomisasi (untuk dibagikan/dipasang di situs lain). */
    public static function export(string $key, array $options, ?string $customCss = null): string
    {
        $base = self::find($key) ?? config('themes.themes.prism');
        $meta = collect($options)->only(['primary', 'accent', 'font_body', 'font_heading', 'radius', 'layout', 'mode'])->all() + $base;
        $exportKey = $base['builtin'] ?? true ? $key.'-kustom' : $key;
        $meta = ['key' => $exportKey, 'name' => ($base['name'] ?? 'Tema').(($base['builtin'] ?? true) ? ' Kustom' : ''), 'version' => $base['version'] ?? '1.0.0',
            'author' => $base['author'] ?? config('app.name')] + self::normalize($meta);

        $path = storage_path('app/private/tema-'.$exportKey.'.zip');
        File::ensureDirectoryExists(dirname($path));
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('theme.json', json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $css = trim(($customCss ?? '')."\n".(self::hasFile($key, 'style.css') ? File::get(self::dir($key).'/style.css') : ''));
        if ($css !== '') {
            $zip->addFromString('style.css', $css."\n");
        }
        if (! ($base['builtin'] ?? true)) {
            foreach (File::allFiles(self::dir($key)) as $f) {
                $rel = str_replace('\\', '/', $f->getRelativePathname());
                if ($rel !== 'theme.json' && $rel !== 'style.css') {
                    $zip->addFile($f->getRealPath(), $rel);
                }
            }
        }
        $zip->close();

        return $path;
    }

    private static function allowedPath(string $rel): bool
    {
        if ($rel === '' || str_contains($rel, '..') || str_contains($rel, '\\') || str_starts_with($rel, '/') || str_contains($rel, ':')) {
            return false;
        }
        if (in_array($rel, ['theme.json', 'style.css', 'README.md', 'readme.txt'], true) || preg_match('/^preview\.(png|jpe?g|webp)$/i', $rel)) {
            return true;
        }

        return (bool) preg_match('#^assets/[A-Za-z0-9._/-]+\.('.implode('|', self::ASSET_EXT).')$#i', $rel);
    }

    private static function validateMeta(array $m, callable $fail): array
    {
        $fonts = fn ($v) => is_string($v) && preg_match('/^[a-z0-9-]{2,40}$/', $v);
        $hex = fn ($v) => is_string($v) && preg_match('/^#[0-9A-Fa-f]{6}$/', $v);

        (is_string($m['name'] ?? null) && trim($m['name']) !== '' && mb_strlen($m['name']) <= 60) || $fail('theme.json: “name” wajib diisi (maks. 60 karakter).');
        foreach (['primary', 'accent'] as $k) {
            ! isset($m[$k]) || $hex($m[$k]) || $fail("theme.json: “{$k}” harus warna hex, mis. #4f46e5.");
        }
        foreach (['font_body', 'font_heading'] as $k) {
            ! isset($m[$k]) || $fonts($m[$k]) || $fail("theme.json: “{$k}” harus slug font Bunny Fonts, mis. inter atau playfair-display.");
        }
        ! isset($m['radius']) || in_array($m['radius'], ['sharp', 'soft', 'rounded', 'pill'], true) || $fail('theme.json: “radius” harus sharp, soft, rounded, atau pill.');
        ! isset($m['layout']) || array_key_exists($m['layout'], config('themes.layouts')) || $fail('theme.json: “layout” harus magazine, store, atau minimal.');
        ! isset($m['mode']) || in_array($m['mode'], ['auto', 'light', 'dark'], true) || $fail('theme.json: “mode” harus auto, light, atau dark.');

        return self::normalize($m);
    }

    private static function normalize(array $m): array
    {
        $str = fn ($v, $max) => is_string($v) ? mb_substr(strip_tags($v), 0, $max) : null;

        return [
            'name' => $str($m['name'] ?? 'Tema', 60),
            'description' => $str($m['description'] ?? '', 200),
            'author' => $str($m['author'] ?? null, 80),
            'version' => $str($m['version'] ?? null, 20),
            'primary' => $m['primary'] ?? '#6366f1',
            'accent' => $m['accent'] ?? '#d946ef',
            'font_body' => $m['font_body'] ?? 'plus-jakarta-sans',
            'font_heading' => $m['font_heading'] ?? ($m['font_body'] ?? 'fraunces'),
            'radius' => $m['radius'] ?? 'rounded',
            'layout' => $m['layout'] ?? 'magazine',
            'mode' => $m['mode'] ?? 'auto',
        ];
    }
}
