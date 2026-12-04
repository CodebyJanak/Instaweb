<?php

namespace App\Support;

use DOMDocument;
use DOMXPath;

/**
 * Reduces an HTML page to the text that matters for facts:
 * title, meta/OpenGraph, JSON-LD (schema.org LocalBusiness is gold), tel:/mailto: links, visible text.
 */
final class HtmlText
{
    public static function extract(string $html): string
    {
        if (! mb_check_encoding($html, 'UTF-8')) {
            $html = mb_convert_encoding($html, 'UTF-8', 'Windows-1252');
        }

        $prev = libxml_use_internal_errors(true);
        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NOWARNING | LIBXML_NOERROR | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $xp = new DOMXPath($dom);
        $out = [];

        $title = trim((string) $xp->evaluate('string(//title)'));
        if ($title !== '') {
            $out[] = 'TITLE: '.$title;
        }

        $meta = [];
        foreach ([
            "//meta[@name='description']",
            "//meta[@property='og:title']",
            "//meta[@property='og:description']",
            "//meta[@property='og:site_name']",
        ] as $q) {
            foreach ($xp->query($q) as $n) {
                $c = trim((string) $n->getAttribute('content'));
                if ($c !== '') {
                    $meta[] = $c;
                }
            }
        }
        if ($meta) {
            $out[] = 'META: '.implode(' | ', array_unique($meta));
        }

        $ld = [];
        foreach ($xp->query("//script[@type='application/ld+json']") as $n) {
            $ld[] = trim($n->textContent);
        }
        if ($ld) {
            $out[] = 'STRUCTURED DATA: '.mb_substr(implode(' ', $ld), 0, 6000);
        }

        $links = [];
        foreach ($xp->query("//a[starts-with(@href,'tel:') or starts-with(@href,'mailto:') or contains(@href,'wa.me')]") as $n) {
            $links[] = trim($n->getAttribute('href'));
        }
        if ($links) {
            $out[] = 'CONTACT LINKS: '.implode(' ', array_unique($links));
        }

        // Remove noise nodes before reading visible text.
        $kill = [];
        foreach ($xp->query('//script|//style|//noscript|//svg|//template|//iframe') as $n) {
            $kill[] = $n;
        }
        foreach ($kill as $n) {
            $n->parentNode?->removeChild($n);
        }
        $body = $xp->query('//body')->item(0);
        $text = $body ? $body->textContent : $dom->textContent;
        $text = trim(preg_replace('/\s+/u', ' ', (string) $text) ?? '');
        if ($text !== '') {
            $out[] = 'PAGE TEXT: '.$text;
        }

        return mb_substr(implode("\n", $out), 0, (int) config('instaweb.max_source_chars'));
    }
}
