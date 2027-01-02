<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Logo dan ikon situs yang diunggah dari Admin → Pengaturan.
 * Setiap unggahan digambar ulang sebagai PNG baru (isi berkas asli tidak pernah disajikan),
 * disimpan di storage/app/public/branding. Tanpa unggahan, dipakai ikon bawaan di public/images.
 */
class Branding
{
    public const ICON_SIZES = [512, 192, 180, 32];

    public static function logo(?Setting $s = null): ?string
    {
        $p = ($s ?? Setting::current())->logo_path;

        return $p && Storage::disk('public')->exists($p) ? Storage::disk('public')->url($p) : null;
    }

    /** Logo untuk mode gelap; jatuh ke logo biasa bila tidak diunggah. */
    public static function logoDark(?Setting $s = null): ?string
    {
        $s ??= Setting::current();
        $p = $s->logo_dark_path;

        return $p && Storage::disk('public')->exists($p) ? Storage::disk('public')->url($p) : null;
    }

    /** URL ikon persegi ukuran tertentu (512, 192, 180, 32). */
    public static function icon(int $size, ?Setting $s = null): string
    {
        $base = ($s ?? Setting::current())->favicon_path; // branding/xxxx (tanpa akhiran)
        if ($base && Storage::disk('public')->exists("{$base}-{$size}.png")) {
            return Storage::disk('public')->url("{$base}-{$size}.png");
        }

        return match ($size) {
            180 => asset('images/apple-touch-icon.png'),
            32 => asset('favicon.ico'),
            192 => asset('images/icon-192.png'),
            default => asset('images/icon-512.png'),
        };
    }

    public static function hasCustomIcon(?Setting $s = null): bool
    {
        $base = ($s ?? Setting::current())->favicon_path;

        return $base && Storage::disk('public')->exists("{$base}-32.png");
    }

    /** Simpan logo (lebar maks. 1200 px), kembalikan path relatif disk public. */
    public static function storeLogo(UploadedFile $file, string $field): string
    {
        $src = self::read($file, $field);
        $w = min(1200, imagesx($src));
        $h = max(1, (int) round(imagesy($src) * $w / imagesx($src)));
        $out = self::canvas($w, $h);
        imagecopyresampled($out, $src, 0, 0, 0, 0, $w, $h, imagesx($src), imagesy($src));
        $path = 'branding/logo-'.Str::lower(Str::random(12)).'.png';
        self::save($out, $path);

        return $path;
    }

    /** Buat ikon persegi di semua ukuran; gambar bukan persegi dipusatkan. Kembalikan path dasar. */
    public static function storeIcon(UploadedFile $file): string
    {
        $src = self::read($file, 'favicon');
        if (min(imagesx($src), imagesy($src)) < 64) {
            throw ValidationException::withMessages(['favicon' => 'Ikon terlalu kecil. Pakai gambar persegi minimal 192×192 piksel (disarankan 512×512).']);
        }
        $base = 'branding/icon-'.Str::lower(Str::random(12));
        foreach (self::ICON_SIZES as $size) {
            $out = self::canvas($size, $size);
            $scale = $size / max(imagesx($src), imagesy($src));
            $w = (int) round(imagesx($src) * $scale);
            $h = (int) round(imagesy($src) * $scale);
            imagecopyresampled($out, $src, intdiv($size - $w, 2), intdiv($size - $h, 2), 0, 0, $w, $h, imagesx($src), imagesy($src));
            self::save($out, "{$base}-{$size}.png");
        }

        return $base;
    }

    public static function deleteLogo(?string $path): void
    {
        if ($path && preg_match('#^branding/logo-[a-z0-9]{12}\.png$#', $path)) {
            Storage::disk('public')->delete($path);
        }
    }

    public static function deleteIcon(?string $base): void
    {
        if ($base && preg_match('#^branding/icon-[a-z0-9]{12}$#', $base)) {
            Storage::disk('public')->delete(array_map(fn ($s) => "{$base}-{$s}.png", self::ICON_SIZES));
        }
    }

    private static function read(UploadedFile $file, string $field)
    {
        $bytes = (string) file_get_contents($file->getRealPath());
        $size = @getimagesizefromstring($bytes);
        if (! $size || $size[0] * $size[1] > 25_000_000 || ! ($img = @imagecreatefromstring($bytes))) {
            throw ValidationException::withMessages([$field => 'Gambar tidak bisa dibaca. Pakai PNG, JPG, atau WebP.']);
        }
        imagepalettetotruecolor($img);

        return $img;
    }

    private static function canvas(int $w, int $h)
    {
        $out = imagecreatetruecolor($w, $h);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
        imagealphablending($out, true);

        return $out;
    }

    private static function save($img, string $path): void
    {
        imagealphablending($img, false);
        imagesavealpha($img, true);
        ob_start();
        imagepng($img, null, 9);
        Storage::disk('public')->put($path, (string) ob_get_clean());
    }
}
