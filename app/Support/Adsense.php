<?php

namespace App\Support;

use App\Models\Setting;
use DOMDocument;
use DOMElement;

/** Google AdSense: ID penerbit, ads.txt, dan penempatan unit iklan di artikel. */
class Adsense
{
    /** Hanya halaman berisi konten. Toko, akun, pesanan, pencarian, dan pratinjau draf bebas iklan. */
    private const ROUTES = ['home', 'articles.index', 'category.show', 'tag.show', 'article.show'];

    /** Artikel dengan paragraf lebih sedikit dari ini tidak disisipi iklan di tengah. */
    private const MIN_PARAGRAPHS = 6;

    public const DEFAULT_POSITION = 3;

    public const MAX_POSITION = 10;

    /** Terima "pub-…", "ca-pub-…", atau seluruh potongan kode; hasilnya selalu "ca-pub-…". */
    public static function clientId(?string $value): ?string
    {
        return preg_match('/\bpub-(\d{16})(?!\d)/', (string) $value, $m) ? 'ca-pub-'.$m[1] : null;
    }

    /** Terima nomor slot saja atau seluruh kode unit iklan. */
    public static function slotId(?string $value): ?string
    {
        $value = trim((string) $value);
        if (preg_match('/data-ad-slot=["\'](\d{6,20})["\']/', $value, $m)) {
            return $m[1];
        }

        return preg_match('/^\d{6,20}$/', $value) ? $value : null;
    }

    /** ID penerbit di dalam kode yang ditempel, bila bukan milik situs ini. */
    public static function foreignClient(?string $code, ?string $client): ?string
    {
        preg_match_all('/\bpub-\d{16}(?!\d)/', (string) $code, $m);
        foreach ($m[0] as $id) {
            if ('ca-'.$id !== $client) {
                return 'ca-'.$id;
            }
        }

        return null;
    }

    /** Nomor slot unit "article" atau "end" yang boleh tampil; null bila kosong atau dimatikan di Admin → Iklan. */
    public static function activeSlot(Setting $site, string $unit): ?string
    {
        $on = $site->adsense_units_enabled !== false && $site->{"adsense_{$unit}_enabled"} !== false;

        return $on && filled($site->adsense_client) ? ($site->{"adsense_slot_{$unit}"} ?: null) : null;
    }

    public static function allowed(Setting $site, bool $noindex = false): bool
    {
        return filled($site->adsense_client) && ! $noindex && request()->routeIs(...self::ROUTES);
    }

    public static function adsTxt(Setting $site): ?string
    {
        return filled($site->adsense_client)
            ? 'google.com, '.substr($site->adsense_client, 3).", DIRECT, f08c47fec0942fa0\n"
            : null;
    }

    /**
     * Sisipkan iklan setelah paragraf ke-$position (di tingkat teratas, jadi tidak pernah di dalam tabel, kutipan, atau daftar).
     * Bila artikelnya lebih pendek dari posisi itu, iklan ditaruh sebelum paragraf terakhir.
     */
    public static function insert(string $html, string $ad, int $position = self::DEFAULT_POSITION): string
    {
        if (trim($html) === '' || trim($ad) === '') {
            return $html;
        }
        $doc = new DOMDocument;
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $root = $doc->getElementById('__root');
        if (! $root) {
            return $html;
        }

        $paragraphs = array_values(array_filter(
            iterator_to_array($root->childNodes),
            fn ($n) => $n instanceof DOMElement && $n->tagName === 'p' && trim($n->textContent, " \n\r\t\u{A0}") !== ''
        ));
        if (count($paragraphs) < self::MIN_PARAGRAPHS) {
            return $html;
        }

        $target = $paragraphs[max(1, min($position, count($paragraphs) - 1)) - 1];
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child).($child->isSameNode($target) ? $ad : '');
        }

        return $out;
    }
}
