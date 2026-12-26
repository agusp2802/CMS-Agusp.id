<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Pembersih HTML untuk isi artikel, halaman, dan deskripsi produk.
 * Hanya tag & atribut format yang dibiarkan; skrip, event handler (onclick, onerror…),
 * URL javascript:/data:, form, dan embed selain YouTube/Vimeo dibuang.
 */
class Html
{
    private const TAGS = [
        'p', 'br', 'hr', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'strong', 'b', 'em', 'i', 'u', 's', 'del', 'ins', 'mark', 'small',
        'sub', 'sup', 'span', 'div', 'a', 'img', 'figure', 'figcaption', 'blockquote', 'q', 'cite', 'pre', 'code', 'kbd',
        'ul', 'ol', 'li', 'dl', 'dt', 'dd', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption', 'colgroup', 'col',
        'picture', 'source', 'video', 'audio', 'iframe', 'details', 'summary', 'abbr', 'time',
    ];

    /** Tag berbahaya: dibuang beserta isinya. Tag lain yang tidak dikenal hanya "dibuka" (isinya dipertahankan). */
    private const DROP = ['script', 'style', 'object', 'embed', 'applet', 'form', 'input', 'button', 'textarea', 'select',
        'option', 'link', 'meta', 'base', 'svg', 'math', 'template', 'noscript', 'frame', 'frameset', 'title', 'head'];

    private const ATTRS = ['href', 'title', 'target', 'rel', 'src', 'srcset', 'sizes', 'alt', 'width', 'height', 'class', 'id',
        'colspan', 'rowspan', 'scope', 'start', 'reversed', 'type', 'loading', 'datetime', 'controls', 'poster', 'style',
        'allowfullscreen', 'frameborder', 'allow', 'open', 'data-list', 'spellcheck'];

    private const URL_ATTRS = ['href', 'src', 'poster'];

    private const IFRAME_HOSTS = ['www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'player.vimeo.com'];

    public static function clean(?string $html): string
    {
        $html = (string) $html;
        if (trim($html) === '') {
            return '';
        }

        $doc = new DOMDocument;
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $doc->getElementById('__root');
        if (! $root) {
            return e(strip_tags($html));
        }
        self::walk($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return $out;
    }

    private static function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $node->removeChild($child);

                continue;
            }
            if (! $child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP, true) || ($tag === 'iframe' && ! self::allowedIframe($child))) {
                $node->removeChild($child);

                continue;
            }
            if (! in_array($tag, self::TAGS, true)) {
                self::walk($child);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }

            self::cleanAttributes($child, $tag);
            self::walk($child);
        }
    }

    private static function cleanAttributes(DOMElement $el, string $tag): void
    {
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->name);
            $value = trim($attr->value);
            $keep = in_array($name, self::ATTRS, true)
                && ! (in_array($name, self::URL_ATTRS, true) && ! self::safeUrl($value, $tag === 'img' && $name === 'src'))
                && ! ($name === 'srcset' && preg_match('/(javascript|vbscript|data):/i', $value))
                && ! ($name === 'style' && preg_match('/expression|url\s*\(|javascript:|@import|behavior|position\s*:\s*fixed/i', $value));
            if (! $keep) {
                $el->removeAttribute($attr->name);
            }
        }

        if ($tag === 'a' && $el->getAttribute('target') === '_blank') {
            $el->setAttribute('rel', 'noopener noreferrer');
        }
        if ($tag === 'img') {
            self::imageHints($el);
        }
        if ($tag === 'iframe') {
            $el->setAttribute('sandbox', 'allow-scripts allow-same-origin allow-presentation allow-popups');
            $el->setAttribute('loading', 'lazy');
        }
    }

    /** Ukuran asli gambar unggahan ditulis di tag supaya teks tidak melompat saat gambar dimuat. */
    private static function imageHints(DOMElement $el): void
    {
        if (! $el->hasAttribute('loading')) {
            $el->setAttribute('loading', 'lazy');
        }
        if ($el->hasAttribute('width') || $el->hasAttribute('height')) {
            return;
        }
        $path = (string) parse_url($el->getAttribute('src'), PHP_URL_PATH);
        if (! preg_match('#/storage/([A-Za-z0-9_\-/]+\.(?:jpe?g|png|gif|webp))$#i', $path, $m)) {
            return;
        }
        $file = storage_path('app/public/'.$m[1]);
        if (is_file($file) && $size = @getimagesize($file)) {
            $el->setAttribute('width', (string) $size[0]);
            $el->setAttribute('height', (string) $size[1]);
        }
    }

    private static function safeUrl(string $url, bool $allowDataImage = false): bool
    {
        $clean = strtolower(preg_replace('/[\x00-\x20]+/', '', html_entity_decode($url)));
        if ($allowDataImage && preg_match('#^data:image/(png|jpe?g|gif|webp);base64,#', $clean)) {
            return true;
        }

        return ! preg_match('/^[a-z][a-z0-9+.-]*:/', $clean) || preg_match('#^(https?|mailto|tel):#', $clean);
    }

    private static function allowedIframe(DOMElement $el): bool
    {
        $src = $el->getAttribute('src');

        return str_starts_with($src, 'https://') && in_array(parse_url($src, PHP_URL_HOST), self::IFRAME_HOSTS, true);
    }
}
