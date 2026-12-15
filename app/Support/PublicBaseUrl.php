<?php

namespace App\Support;

/**
 * Normalizes the farm's public base URL (used inside printed QR codes): only a scheme
 * (http/https), a host and an optional port are allowed — no path, query, fragment or
 * credentials. Returns e.g. "https://dedyjayafarm.com" without trailing slash, or null.
 */
final class PublicBaseUrl
{
    public static function normalize(string $url): ?string
    {
        $url = trim($url);

        if ($url === '' || preg_match('/\s/', $url) === 1) {
            return null;
        }

        $parts = parse_url($url);

        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);

        if (! in_array($scheme, ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || ! in_array($parts['path'] ?? '', ['', '/'], true)
            || str_contains($url, '?') || str_contains($url, '#')
        ) {
            return null;
        }

        if ($host !== 'localhost' && (! str_contains($host, '.') || filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false)) {
            return null;
        }

        return $scheme.'://'.$host.(isset($parts['port']) ? ':'.$parts['port'] : '');
    }
}
