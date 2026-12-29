<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Mengunduh foto berlisensi bebas dan mengecilkannya untuk gambar utama artikel. */
class Photo
{
    /** Hanya situs foto ini yang boleh diunduh server. */
    private const HOSTS = ['upload.wikimedia.org', 'live.staticflickr.com', 'cdn.stocksnap.io', 'images.rawpixel.com', 'img.rawpixel.com'];

    private const WIDTH = 1400;

    public static function allowed(string $url): bool
    {
        return parse_url($url, PHP_URL_SCHEME) === 'https' && parse_url($url, PHP_URL_PORT) === null
            && in_array(strtolower((string) parse_url($url, PHP_URL_HOST)), self::HOSTS, true);
    }

    /** @return string isi berkas JPEG */
    public static function fetch(string $url): string
    {
        throw_unless(self::allowed($url), RuntimeException::class, 'Alamat foto tidak diizinkan.');
        $response = Http::withUserAgent('article-photo-search/1.0')->withoutRedirecting()
            ->connectTimeout(10)->timeout(30)->retry(2, 1500)->get($url);
        $data = $response->successful() ? $response->body() : '';
        $info = $data !== '' && strlen($data) < 25_000_000 ? @getimagesizefromstring($data) : false;
        throw_if(! $info || $info[0] < 800 || $info[0] * $info[1] > 50_000_000, RuntimeException::class, 'Berkas foto tidak bisa dipakai.');

        $old = ini_set('memory_limit', '512M'); // foto asli bisa puluhan megapiksel
        try {
            $src = @imagecreatefromstring($data);
            throw_unless($src, RuntimeException::class, 'Berkas foto rusak.');
            $w = min(self::WIDTH, $info[0]);
            $h = (int) round($info[1] * $w / $info[0]);
            $out = imagecreatetruecolor($w, $h);
            imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
            imagecopyresampled($out, $src, 0, 0, 0, 0, $w, $h, $info[0], $info[1]);
            imageinterlace($out, true);
            ob_start();
            imagejpeg($out, null, 82);

            return ob_get_clean();
        } finally {
            unset($src, $out);
            if ($old !== false) {
                @ini_set('memory_limit', $old);
            }
        }
    }
}
