<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Membuat gambar sampul artikel (1200x675 JPEG) dari teks pendek dan warna kategori.
 * Teks ditaruh di tengah agar tetap utuh saat dipotong menjadi 21:9 atau 16:10.
 */
class Cover
{
    private const W = 1200;

    private const H = 675;

    public static function make(string $big, string $small, string $category, string $accent, int $seed = 0): string
    {
        $im = imagecreatetruecolor(self::W * 2, self::H * 2); // digambar 2x lalu diperkecil supaya tepinya halus
        [$r, $g, $b] = self::rgb($accent);
        for ($y = 0; $y < self::H * 2; $y++) {
            $t = $y / (self::H * 2);
            imageline($im, 0, $y, self::W * 2, $y, imagecolorallocate($im,
                (int) ($r * (0.62 - 0.40 * $t) + 15 * $t), (int) ($g * (0.62 - 0.40 * $t) + 23 * $t), (int) ($b * (0.62 - 0.40 * $t) + 42 * $t)));
        }
        self::pattern($im, $r, $g, $b, $seed);

        $white = imagecolorallocate($im, 255, 255, 255);
        $soft = imagecolorallocatealpha($im, 255, 255, 255, 28);
        $light = imagecolorallocate($im, ...array_map(fn ($c) => (int) ($c + (255 - $c) * 0.6), [$r, $g, $b]));
        $serif = resource_path('fonts/Fraunces-Bold.ttf');
        $sans = resource_path('fonts/PlusJakartaSans-SemiBold.ttf');

        // Ukuran huruf besar menyesuaikan sampai muat paling banyak dua baris.
        for ($size = 190; $size > 70; $size -= 6) {
            $lines = self::wrap(self::clean($big), $serif, $size, 1900);
            if (count($lines) <= 2 && max(array_map(fn ($l) => self::width($l, $serif, $size), $lines)) <= 1900) {
                break;
            }
        }
        $sub = array_filter(array_slice(self::wrap(self::clean($small), $sans, 44, 1700), 0, 2));
        $lead = (int) ($size * 1.45);
        $height = 90 + count($lines) * $lead + 30 + count($sub) * 78;
        $y = (int) ((self::H * 2 - $height) / 2) + 40;

        imagettftext($im, 30, 0, 200, $y, $light, $sans, mb_strtoupper(self::clean($category)));
        $y += (int) ($size * 1.5) + 30;
        foreach ($lines as $line) {
            imagettftext($im, $size, 0, 196, $y, $white, $serif, $line);
            $y += $lead;
        }
        $y += 74 - $lead + (int) ($size * 0.35);
        foreach ($sub as $line) {
            imagettftext($im, 44, 0, 200, $y + 30, $soft, $sans, $line);
            $y += 78;
        }

        $out = imagecreatetruecolor(self::W, self::H);
        imagecopyresampled($out, $im, 0, 0, 0, 0, self::W, self::H, self::W * 2, self::H * 2);
        ob_start();
        imagejpeg($out, null, 88);

        return ob_get_clean();
    }

    private static function pattern($im, int $r, int $g, int $b, int $seed): void
    {
        $mix = fn (float $m, int $a) => imagecolorallocatealpha($im, (int) ($r + (255 - $r) * $m), (int) ($g + (255 - $g) * $m), (int) ($b + (255 - $b) * $m), $a);
        $w = self::W * 2;
        $h = self::H * 2;
        switch ($seed % 3) {
            case 0: // lingkaran bertumpuk di kanan
                foreach ([1500, 1150, 800, 450] as $i => $d) {
                    imagefilledellipse($im, $w - 120, (int) ($h * .5), $d, $d, $mix(.12 * $i, 112));
                }
                break;
            case 1: // batang naik
                foreach ([260, 420, 360, 620, 900] as $i => $t) {
                    imagefilledrectangle($im, $w - 1000 + $i * 200, $h - $t, $w - 1000 + $i * 200 + 150, $h, $mix(.3, 108));
                }
                break;
            default: // bidang miring
                foreach ([0, 260, 520] as $i => $dx) {
                    imagefilledpolygon($im, [$w - 900 + $dx, $h, $w - 300 + $dx, 0, $w - 120 + $dx, 0, $w - 720 + $dx, $h], $mix(.2 + .15 * $i, 110));
                }
        }
        for ($x = 60; $x < $w; $x += 64) {
            for ($y = 60; $y < $h; $y += 64) {
                imagefilledellipse($im, $x, $y, 5, 5, imagecolorallocatealpha($im, 255, 255, 255, 116));
            }
        }
    }

    private static function wrap(string $text, string $font, int $size, int $max): array
    {
        $lines = [''];
        foreach (explode(' ', $text) as $word) {
            $try = trim(end($lines).' '.$word);
            if (end($lines) === '' || self::width($try, $font, $size) <= $max) {
                $lines[array_key_last($lines)] = $try;
            } else {
                $lines[] = $word;
            }
        }

        return $lines;
    }

    private static function width(string $text, string $font, int $size): int
    {
        $box = imagettfbbox($size, 0, $font, $text);

        return $box[2] - $box[0];
    }

    /** Emoji dan simbol yang tidak ada di huruf dibuang. */
    private static function clean(string $text): string
    {
        return trim(Str::squish(preg_replace('/[^\p{L}\p{N}\p{P}\p{Sc}+=<>%°×\s]/u', '', $text)));
    }

    private static function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return preg_match('/^[0-9a-f]{6}$/i', $hex) ? array_map('hexdec', str_split($hex, 2)) : [79, 70, 229];
    }
}
