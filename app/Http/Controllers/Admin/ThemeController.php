<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Audit;
use App\Support\Theme;
use App\Support\ThemeRepository;
use ZipArchive;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ThemeController extends Controller
{
    public function index()
    {
        $setting = Setting::current();

        return view('admin.themes', [
            'setting' => $setting,
            'theme' => Theme::current($setting),
            'themes' => ThemeRepository::visible($setting),
            'hiddenThemes' => collect((array) ($setting->hidden_themes ?? []))
                ->mapWithKeys(fn ($k) => [$k => config("themes.themes.$k.name")])->filter()->all(),
            'fonts' => config('themes.fonts'),
            'layouts' => config('themes.layouts'),
        ]);
    }

    public function activate(Request $request)
    {
        $themes = ThemeRepository::visible();
        $data = $request->validate(['theme' => ['required', Rule::in(array_keys($themes))]]);
        $name = $themes[$data['theme']]['name'];
        $setting = $this->setting();
        // Ganti tema = mulai dari gaya bawaan tema itu, tapi pertahankan konten (pengumuman & susunan bagian).
        $keep = collect((array) $setting->theme_options)->only(['announcement', 'announcement_url', 'sections', 'show_popular', ...Theme::CONTENT_KEYS])->all();
        // Susunan bagian hanya dibawa bila jenis tata letaknya sama (Bisnis ↔ Bisnis, klasik ↔ klasik).
        $toBusiness = ($themes[$data['theme']]['layout'] ?? null) === 'business';
        $fromBusiness = (bool) array_intersect((array) ($keep['sections'] ?? []), Theme::BUSINESS_SECTIONS);
        if ($toBusiness !== $fromBusiness) {
            unset($keep['sections']);
        }
        $setting->forceFill(['active_template' => $data['theme'], 'theme_options' => $keep])->save();
        Audit::log('themes', 'activate', 'Mengaktifkan tema '.$name);

        return back()->with('success', 'Tema '.$name.' diaktifkan.');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'primary' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'font_body' => ['required', 'regex:/^[a-z0-9-]{2,40}$/'],
            'font_heading' => ['required', 'regex:/^[a-z0-9-]{2,40}$/'],
            'custom_css' => ['nullable', 'string', 'max:20000'],
            'radius' => ['required', Rule::in(['sharp', 'soft', 'rounded', 'pill'])],
            'layout' => ['required', Rule::in(array_keys(config('themes.layouts')))],
            'mode' => ['required', Rule::in(['auto', 'light', 'dark'])],
            'sections' => ['nullable', 'array'],
            'sections.*' => [Rule::in(array_keys(Theme::SECTIONS))],
            'announcement' => ['nullable', 'string', 'max:160'],
            'announcement_url' => ['nullable', 'string', 'max:255', 'regex:#^(https?://|/(?!/))[^\s"\'<>]*$#'],
            'ink' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'surface' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'hero_badge' => ['nullable', 'string', 'max:60'],
            'hero_title' => ['nullable', 'string', 'max:120'],
            'hero_text' => ['nullable', 'string', 'max:300'],
            'hero_image' => ['nullable', 'string', 'max:255', 'regex:#^(https://|/(?!/))[^\s"\'<>]+$#'],
            'about_title' => ['nullable', 'string', 'max:120'],
            'about_text' => ['nullable', 'string', 'max:600'],
        ], ['hero_image.regex' => 'Gambar hero harus URL https:// atau path yang diawali /.']);
        $data['sections'] = array_values($request->input('order') ? collect(explode(',', $request->input('order')))
            ->filter(fn ($s) => in_array($s, $data['sections'] ?? [], true))->all() : ($data['sections'] ?? []));
        $data['show_popular'] = $request->boolean('show_popular');

        $this->setting()->forceFill(['theme_options' => $data])->save();
        Audit::log('themes', 'customize', 'Menyesuaikan tampilan tema');

        return back()->with('success', 'Tampilan disimpan. Buka situs untuk melihat hasilnya.');
    }

    public function upload(Request $request)
    {
        $request->validate(['theme_zip' => ['required', 'file', 'mimes:zip', 'max:10240']], [
            'theme_zip.mimes' => 'Paket tema harus berupa file .zip.',
        ]);
        $key = ThemeRepository::install($request->file('theme_zip'));
        $name = ThemeRepository::find($key)['name'];
        Audit::log('themes', 'upload', 'Mengunggah tema '.$name);

        if ($request->boolean('activate')) {
            $this->setting()->forceFill(['active_template' => $key, 'theme_options' => null])->save();

            return back()->with('success', "Tema {$name} berhasil dipasang dan diaktifkan.");
        }

        return back()->with('success', "Tema {$name} berhasil dipasang. Klik Aktifkan untuk memakainya.");
    }

    public function destroy(string $key)
    {
        $setting = $this->setting();
        $theme = ThemeRepository::visible($setting)[$key] ?? null;
        abort_if(! $theme, 404);
        if ($setting->active_template === $key) {
            return back()->with('error', 'Tema yang sedang aktif tidak bisa dihapus. Aktifkan tema lain dulu.');
        }

        if ($theme['builtin']) {
            // Tema bawaan tertanam di kode, jadi "dihapus" = disembunyikan dan bisa dipulihkan kapan saja.
            $setting->forceFill(['hidden_themes' => array_values(array_unique([...(array) $setting->hidden_themes, $key]))])->save();
            Audit::log('themes', 'delete', 'Menghapus tema bawaan '.$theme['name']);

            return back()->with('success', 'Tema '.$theme['name'].' dihapus dari galeri. Bisa dipulihkan lewat tautan “Pulihkan” di atas galeri.');
        }

        ThemeRepository::delete($key);
        Audit::log('themes', 'delete', 'Menghapus tema '.$theme['name']);

        return back()->with('success', 'Tema '.$theme['name'].' dihapus permanen.');
    }

    public function restore(Request $request)
    {
        $setting = $this->setting();
        $hidden = (array) $setting->hidden_themes;
        $key = $request->input('theme');
        $restored = $key ? array_intersect($hidden, [$key]) : $hidden;
        $setting->forceFill(['hidden_themes' => array_values(array_diff($hidden, $restored)) ?: null])->save();
        Audit::log('themes', 'restore', 'Memulihkan tema bawaan: '.implode(', ', $restored));

        return back()->with('success', count($restored) > 1 ? 'Semua tema bawaan dipulihkan.' : 'Tema dipulihkan.');
    }

    public function export()
    {
        $setting = Setting::current();
        $theme = Theme::current($setting);
        $path = ThemeRepository::export($theme->key, $theme->options, $theme->get('custom_css'));

        return response()->download($path)->deleteFileAfterSend();
    }

    public function sample()
    {
        $path = storage_path('app/private/contoh-tema-neon.zip');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('theme.json', json_encode([
            'key' => 'neon',
            'name' => 'Neon',
            'description' => 'Contoh tema unggahan: gelap dengan aksen hijau neon.',
            'author' => 'agusp.id',
            'version' => '1.0.0',
            'primary' => '#22c55e',
            'accent' => '#a3e635',
            'font_body' => 'space-grotesk',
            'font_heading' => 'space-grotesk',
            'radius' => 'soft',
            'layout' => 'store',
            'mode' => 'dark',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $zip->addFromString('style.css', <<<'CSS'
/* style.css opsional: dimuat setelah gaya bawaan, jadi bisa menimpa apa saja. */
.card { box-shadow: 0 0 0 1px color-mix(in oklab, var(--brand) 25%, transparent); }
.card-hover:hover { box-shadow: 0 0 30px -6px var(--brand); }
h1, h2 { letter-spacing: -0.02em; }
/* Gambar/font di folder assets/ bisa dipakai dengan url('assets/nama-file.png') */
CSS);
        $zip->addFromString('README.md', <<<'MD'
# Paket tema agusp.id

Struktur ZIP:

    theme.json        wajib: nama, warna, font, sudut, tata letak, mode
    style.css         opsional: CSS tambahan
    preview.png       opsional: gambar pratinjau di Admin → Tema (rasio 16:10)
    assets/           opsional: gambar (png/jpg/webp/gif/svg) & font (woff/woff2/ttf/otf)

Isi theme.json:
- key: id unik (huruf kecil, angka, tanda hubung). Mengunggah key yang sama = memperbarui tema.
- name, description, author, version
- primary, accent: warna hex (#rrggbb)
- font_body, font_heading: slug font dari https://fonts.bunny.net (mis. inter, poppins, playfair-display)
- radius: sharp | soft | rounded | pill
- layout: magazine | store | minimal
- mode: auto | light | dark

Variabel CSS yang tersedia: --brand, --accent, --color-brand-50 … --color-brand-700, --font-sans, --font-serif.
Paket tidak boleh berisi file PHP/Blade/JS.
MD);
        $zip->close();

        return response()->download($path)->deleteFileAfterSend();
    }

    public function reset()
    {
        $this->setting()->forceFill(['theme_options' => null])->save();

        return back()->with('success', 'Kustomisasi dikembalikan ke bawaan tema.');
    }

    private function setting(): Setting
    {
        return Setting::query()->first() ?? Setting::create(['site_name' => config('app.name'), 'active_template' => 'prism']);
    }
}
