<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Menggabungkan tema aktif dengan opsi kustom dari pengaturan,
 * lalu menghasilkan variabel CSS dan URL font untuk layout publik.
 */
class Theme
{
    public const SECTIONS = [
        'featured' => 'Artikel unggulan',
        'products' => 'Produk digital',
        'categories' => 'Jelajah kategori',
        'latest' => 'Artikel terbaru',
        'newsletter' => 'Ajakan kontak / CTA',
        'hero' => 'Hero bisnis + kartu statistik',
        'trust' => 'Strip pembaca & topik',
        'about' => 'Tentang kami',
        'services' => 'Topik unggulan (kartu)',
        'stats' => 'Band angka (gelap)',
    ];

    /** Bagian yang dirancang khusus untuk tata letak Bisnis. */
    public const BUSINESS_SECTIONS = ['hero', 'trust', 'about', 'services', 'stats'];

    /** Isi teks yang bisa diubah per situs dan tetap dipertahankan saat ganti tema. */
    public const CONTENT_KEYS = ['hero_badge', 'hero_title', 'hero_text', 'hero_image', 'about_title', 'about_text'];

    public static function defaultSections(string $layout): array
    {
        return match ($layout) {
            'business' => ['hero', 'trust', 'about', 'services', 'products', 'stats', 'latest'],
            'store' => ['products', 'featured', 'categories', 'latest', 'newsletter'],
            default => ['featured', 'products', 'categories', 'latest', 'newsletter'],
        };
    }

    public array $options;

    public function __construct(public string $key, array $overrides = [])
    {
        $base = ThemeRepository::find($key);
        $this->key = $base ? $key : 'prism';
        $defaults = ($base ?? config('themes.themes.prism')) + [
            'announcement' => null,
            'announcement_url' => null,
            'show_popular' => true,
        ];
        $this->options = array_merge($defaults, array_filter($overrides, fn ($v) => $v !== null && $v !== ''));
        if (! array_key_exists('sections', $overrides)) {
            $this->options['sections'] = self::defaultSections((string) $this->options['layout']);
        }
    }

    public static function current(?Setting $setting = null): self
    {
        $attrs = request()->attributes;
        if (! $setting && $attrs->has('theme')) {
            return $attrs->get('theme');
        }
        $setting ??= Setting::current();
        $theme = new self((string) $setting->active_template, (array) ($setting->theme_options ?? []));
        $attrs->set('theme', $theme);

        return $theme;
    }

    public function get(string $key, $default = null)
    {
        return $this->options[$key] ?? $default;
    }

    public function sections(): array
    {
        return array_values(array_intersect((array) $this->get('sections', []), array_keys(self::SECTIONS)));
    }

    public function has(string $section): bool
    {
        return in_array($section, $this->sections(), true);
    }

    /** Font dikenali dari daftar bawaan, atau slug Bunny Fonts apa pun (mis. dari tema unggahan). */
    public static function font(string $slug): array
    {
        $slug = preg_match('/^[a-z0-9-]{2,40}$/', $slug) ? $slug : 'plus-jakarta-sans';

        return config("themes.fonts.$slug") ?? [
            'label' => \Illuminate\Support\Str::headline($slug),
            'family' => "'".\Illuminate\Support\Str::headline($slug)."'",
            'weights' => '400,500,600,700',
            'slug' => $slug,
        ];
    }

    public function fontFamily(string $which): string
    {
        $font = self::font((string) $this->get($which === 'heading' ? 'font_heading' : 'font_body'));
        $fallback = str_contains($font['label'], 'serif') ? 'ui-serif, Georgia, serif' : 'ui-sans-serif, system-ui, sans-serif';

        return $font['family'].', '.$fallback;
    }

    public function fontsUrl(): string
    {
        $fonts = collect([$this->get('font_body'), $this->get('font_heading')])->unique()
            ->map(fn ($k) => preg_match('/^[a-z0-9-]{2,40}$/', (string) $k) ? $k.':'.self::font($k)['weights'] : null)->filter();

        return 'https://fonts.bunny.net/css?family='.$fonts->implode('|').'&display=swap';
    }

    /** URL stylesheet tambahan: style.css dari paket tema + CSS kustom dari admin. */
    public function stylesheetUrl(): ?string
    {
        $hasPackageCss = ThemeRepository::hasFile($this->key, 'style.css');
        $custom = trim((string) $this->get('custom_css', ''));
        if (! $hasPackageCss && $custom === '') {
            return null;
        }

        return route('theme.css', ['key' => $this->key, 'v' => substr(md5($custom.($hasPackageCss ? filemtime(ThemeRepository::dir($this->key).'/style.css') : '')), 0, 10)]);
    }

    /** Angka ringkas ala Indonesia: 36538 → "36,5 rb". */
    public static function compact(int|float $n): string
    {
        foreach ([1_000_000_000 => 'M', 1_000_000 => 'jt', 1_000 => 'rb'] as $size => $unit) {
            if ($n >= $size) {
                return rtrim(rtrim(number_format($n / $size, 1, ',', '.'), '0'), ',').' '.$unit;
            }
        }

        return number_format($n, 0, ',', '.');
    }

    public function cssVariables(): string
    {
        $p = $this->get('primary', '#6366f1');
        $a = $this->get('accent', '#d946ef');
        $radius = [
            'sharp' => ['0.125rem', '0.25rem', '0.25rem', '9999px'],
            'soft' => ['0.375rem', '0.5rem', '0.75rem', '9999px'],
            'rounded' => ['0.5rem', '0.75rem', '1rem', '9999px'],
            'pill' => ['0.75rem', '1rem', '1.5rem', '9999px'],
        ][$this->get('radius', 'rounded')] ?? ['0.5rem', '0.75rem', '1rem', '9999px'];

        $ink = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $this->get('ink')) ? $this->get('ink') : '#0f172a';
        $surface = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $this->get('surface')) ? $this->get('surface') : null;

        return ($surface ? "html:not(.dark) body{background-color:{$surface}}" : '')
            .":root{--brand:{$p};--accent:{$a};--ink:{$ink};"
            ."--color-brand-50:color-mix(in oklab,{$p} 8%,white);"
            ."--color-brand-100:color-mix(in oklab,{$p} 16%,white);"
            ."--color-brand-500:{$p};"
            ."--color-brand-600:color-mix(in oklab,{$p} 88%,black);"
            ."--color-brand-700:color-mix(in oklab,{$p} 72%,black);--color-accent:{$a};"
            .'--font-sans:'.$this->fontFamily('body').';'
            .'--font-serif:'.$this->fontFamily('heading').';'
            ."--radius-lg:{$radius[0]};--radius-xl:{$radius[1]};--radius-2xl:{$radius[2]};}";
    }
}
