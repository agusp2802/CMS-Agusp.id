<?php

namespace App\Support;

use App\Models\Article;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Pembantu SEO: judul, URL kanonik, gambar bagikan, dan data terstruktur (JSON-LD). */
class Seo
{
    /** Tambahkan nama situs hanya bila judul masih muat di hasil pencarian (±65 karakter). */
    public static function title(string $title, string $siteName): string
    {
        $full = $title.' · '.$siteName;

        return mb_strlen($full) <= 65 ? $full : $title;
    }

    /** URL halaman ini tanpa parameter pelacakan/filter; hanya nomor halaman (>1) yang dipertahankan. */
    public static function canonical(): string
    {
        $page = (int) request()->query('page');

        return url(request()->path()).($page > 1 ? '?page='.$page : '');
    }

    /** Ringkasan teks polos untuk meta description. */
    public static function excerpt(?string $html, int $limit = 155): ?string
    {
        $text = Str::squish(html_entity_decode(strip_tags(str_replace('<', ' <', (string) $html)), ENT_QUOTES | ENT_HTML5));

        return $text === '' ? null : Str::limit($text, $limit, '…', preserveWords: true);
    }

    public static function defaultImage(?Setting $site = null): string
    {
        $path = $site?->seo_default_og_image_path;

        return $path && Storage::disk('public')->exists($path)
            ? url(Storage::disk('public')->url($path))
            : asset('images/og-default.png');
    }

    /** Kode verifikasi Search Console; menerima kode saja atau seluruh tag <meta>. */
    public static function verificationCode(?string $value): ?string
    {
        $value = trim((string) $value);
        if (preg_match('/content=["\']([^"\']+)["\']/i', $value, $m)) {
            $value = $m[1];
        }

        return $value === '' ? null : $value;
    }

    /** Cetak satu blok JSON-LD; JSON_HEX_TAG mencegah isi menutup tag <script>. */
    public static function script(array $graph): string
    {
        return '<script type="application/ld+json">'.json_encode(
            ['@context' => 'https://schema.org', '@graph' => $graph],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE
        ).'</script>';
    }

    public static function organization(Setting $site): array
    {
        return array_filter([
            '@type' => 'Organization',
            '@id' => url('/').'#organization',
            'name' => $site->site_name,
            'url' => url('/'),
            'logo' => ['@type' => 'ImageObject', 'url' => asset('images/icon-512.png'), 'width' => 512, 'height' => 512],
            'email' => $site->contact_email,
            'sameAs' => array_values(array_filter([$site->social_instagram, $site->social_x, $site->social_github, $site->social_linkedin])),
        ]);
    }

    public static function home(Setting $site): string
    {
        return self::script([
            self::organization($site),
            array_filter([
                '@type' => 'WebSite',
                '@id' => url('/').'#website',
                'name' => $site->site_name,
                'url' => url('/'),
                'description' => $site->seo_home_description ?: $site->site_description,
                'inLanguage' => 'id-ID',
                'publisher' => ['@id' => url('/').'#organization'],
            ]),
        ]);
    }

    public static function article(Article $article, Setting $site): string
    {
        $url = route('article.show', $article->slug);
        $modified = $article->updated_at?->max($article->published_at) ?? $article->published_at;

        return self::script([
            self::organization($site),
            array_filter([
                '@type' => 'BlogPosting',
                '@id' => $url.'#article',
                'mainEntityOfPage' => $url,
                'headline' => $article->title,
                'description' => $article->meta_description ?: $article->summary,
                'image' => [$article->image_url ? url($article->image_url) : self::defaultImage($site)],
                'datePublished' => $article->published_at->toAtomString(),
                'dateModified' => $modified->toAtomString(),
                'author' => ['@type' => 'Person', 'name' => $article->author?->name ?? 'Redaksi', 'url' => url('/tentang')],
                'publisher' => ['@id' => url('/').'#organization'],
                'articleSection' => $article->category?->name,
                'keywords' => $article->tags->pluck('name')->implode(', '),
                'inLanguage' => 'id-ID',
            ]),
            self::breadcrumbs(array_filter([
                'Beranda' => route('home'),
                'Artikel' => route('articles.index'),
                (string) $article->category?->name => $article->category ? route('category.show', $article->category) : null,
                $article->title => $url,
            ])),
        ]);
    }

    public static function product(Product $product): string
    {
        $url = route('store.show', $product);

        return self::script([
            array_filter([
                '@type' => 'Product',
                '@id' => $url.'#product',
                'name' => $product->name,
                'description' => $product->meta_description ?: ($product->tagline ?: self::excerpt($product->description)),
                'image' => $product->cover_url ? url($product->cover_url) : null,
                'category' => $product->type_label,
                'offers' => [
                    '@type' => 'Offer',
                    'url' => $url,
                    'price' => $product->final_price,
                    'priceCurrency' => 'IDR',
                    'availability' => 'https://schema.org/InStock',
                ],
            ]),
            self::breadcrumbs([
                'Beranda' => route('home'),
                'Produk' => route('store.index'),
                $product->name => $url,
            ]),
        ]);
    }

    /** @param array<string,string> $items nama => URL */
    private static function breadcrumbs(array $items): array
    {
        $i = 0;

        return ['@type' => 'BreadcrumbList', 'itemListElement' => array_map(function ($name, $url) use (&$i) {
            return ['@type' => 'ListItem', 'position' => ++$i, 'name' => (string) $name, 'item' => $url];
        }, array_keys($items), $items)];
    }
}
