<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\Theme;
use App\Support\ThemeRepository;
use Illuminate\Support\Facades\File;

class ThemeAssetController extends Controller
{
    /** CSS gabungan: style.css paket tema + CSS kustom admin. URL aset relatif diarahkan ke route aset. */
    public function css(string $key)
    {
        abort_unless(ThemeRepository::exists($key), 404);
        $css = '';
        if (ThemeRepository::hasFile($key, 'style.css')) {
            $base = route('theme.asset', ['key' => $key, 'path' => '']);
            $css .= preg_replace_callback('/url\(\s*([\'"]?)(?!data:|https?:|\/)([^\'")]+)\1\s*\)/i',
                fn ($m) => 'url('.$m[1].rtrim($base, '/').'/'.ltrim($m[2], './').$m[1].')',
                File::get(ThemeRepository::dir($key).'/style.css'));
        }
        $setting = Setting::current();
        if ($setting->active_template === $key) {
            $css .= "\n/* CSS kustom dari admin */\n".Theme::current($setting)->get('custom_css', '');
        }

        return response(str_ireplace('</style', '', $css), 200, [
            'Content-Type' => 'text/css; charset=UTF-8',
            'Cache-Control' => 'public, max-age=31536000',
        ]);
    }

    public function asset(string $key, string $path)
    {
        abort_unless(preg_match('#^(preview\.(png|jpe?g|webp)|assets/[A-Za-z0-9._/-]+)$#i', $path) && ! str_contains($path, '..'), 404);
        abort_unless(ThemeRepository::hasFile($key, $path), 404);
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        abort_unless(in_array($ext, array_merge(ThemeRepository::ASSET_EXT, ['png', 'jpg', 'jpeg', 'webp']), true), 404);

        return response()->file(ThemeRepository::dir($key).'/'.$path, [
            'Content-Type' => [
                'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif',
                'svg' => 'image/svg+xml', 'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'otf' => 'font/otf', 'css' => 'text/css',
            ][$ext],
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
