<?php

namespace App\Support;

/**
 * Turns raw user-pasted links into normalized URLs and tells us what kind of link it is,
 * so each kind can be handled by the right extractor (social blocks scraping, GBP needs search, etc.).
 */
final class LinkClassifier
{
    /** host => label */
    private const SOCIAL = [
        'instagram.com' => 'instagram',
        'facebook.com' => 'facebook',
        'fb.com' => 'facebook',
        'fb.me' => 'facebook',
        'twitter.com' => 'x',
        'x.com' => 'x',
        'linkedin.com' => 'linkedin',
        'youtube.com' => 'youtube',
        'youtu.be' => 'youtube',
        'tiktok.com' => 'tiktok',
        'wa.me' => 'whatsapp',
        'pinterest.com' => 'pinterest',
        'threads.net' => 'threads',
    ];

    private const GOOGLE_SHORT_HOSTS = [
        'maps.app.goo.gl', 'goo.gl', 'g.page', 'g.co', 'business.google.com', 'share.google',
    ];

    /** Returns a clean https URL or null when the input is not a usable link. */
    public static function normalize(string $raw): ?string
    {
        $raw = trim($raw, " \t\n\r\0\x0B,;");
        if ($raw === '') {
            return null;
        }
        if (! preg_match('~^https?://~i', $raw)) {
            $raw = 'https://'.$raw;
        }
        $host = parse_url($raw, PHP_URL_HOST);
        if (! $host || ! str_contains($host, '.')) {
            return null;
        }
        if (! filter_var($raw, FILTER_VALIDATE_URL)) {
            return null;
        }

        return $raw;
    }

    /**
     * @return array{0: string, 1: string} [type, label]  type: social | gbp | link
     */
    public static function classify(string $url): array
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = preg_replace('/^(www|m|mobile|web)\./', '', $host);
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));

        foreach (self::SOCIAL as $domain => $label) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return ['social', $label];
            }
        }

        if (in_array($host, self::GOOGLE_SHORT_HOSTS, true)) {
            return ['gbp', 'google-business'];
        }
        if (str_contains($host, 'google.') && (str_starts_with($path, '/maps') || str_contains($path, '/place'))) {
            return ['gbp', 'google-business'];
        }

        return ['link', $host];
    }
}
