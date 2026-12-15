<?php

namespace App\Support;

/**
 * Embeddable Google Maps URL (no API key) for the contact page, built from the farm's Google
 * Maps link: an embed link is used as is, coordinates (`@lat,lng` or `?q=lat,lng`) are pinned,
 * otherwise (short maps.app.goo.gl links cannot be embedded) the address is searched.
 */
final class GoogleMapsEmbed
{
    private const string BASE = 'https://www.google.com/maps';

    public static function url(?string $mapsUrl, ?string $address): ?string
    {
        $mapsUrl = trim((string) $mapsUrl);
        $address = trim((string) $address);

        if ($mapsUrl !== '' && preg_match('#^https://(www\.)?google\.[a-z.]+/maps/embed\?#i', $mapsUrl) === 1) {
            return $mapsUrl;
        }

        $coordinates = $mapsUrl !== '' && str_starts_with(strtolower($mapsUrl), 'https://') ? self::coordinates($mapsUrl) : null;
        $place = $coordinates ?? ($address !== '' ? $address : null);

        return $place === null ? null : self::BASE.'?q='.rawurlencode($place).'&output=embed';
    }

    private static function coordinates(string $url): ?string
    {
        $number = '-?\d{1,3}\.\d+';

        if (preg_match("#@({$number}),({$number})#", $url, $match) === 1) {
            return $match[1].','.$match[2];
        }

        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $q = $query['q'] ?? $query['query'] ?? $query['ll'] ?? null;

        if (is_string($q) && preg_match("#^\s*({$number})\s*,\s*({$number})\s*$#", $q, $match) === 1) {
            return $match[1].','.$match[2];
        }

        return null;
    }
}
