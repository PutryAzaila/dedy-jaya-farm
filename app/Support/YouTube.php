<?php

namespace App\Support;

use Closure;

/**
 * YouTube link helper (rules carried over from the old app): accepts youtu.be and
 * youtube.com / www. / m. links in the watch?v=, embed/, shorts/ and live/ forms with an
 * 11-character video id, and turns them into a privacy-friendly nocookie embed URL.
 */
class YouTube
{
    public const string INVALID_MESSAGE = 'Masukkan tautan video YouTube yang valid.';

    /**
     * Embed URL (https://www.youtube-nocookie.com/embed/{id}) or null when the link is not a valid YouTube video.
     */
    public static function embed(?string $url): ?string
    {
        $videoId = self::videoId($url);

        return $videoId === null ? null : 'https://www.youtube-nocookie.com/embed/'.$videoId;
    }

    public static function videoId(?string $url): ?string
    {
        if (! $url || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        $videoId = null;

        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
            $videoId = explode('/', $path)[0];
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
            if ($path === 'watch') {
                parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
                $videoId = $query['v'] ?? null;
            } elseif (preg_match('~^(?:embed|shorts|live)/([^/]+)~', $path, $matches) === 1) {
                $videoId = $matches[1];
            }
        }

        if (! is_string($videoId) || preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) !== 1) {
            return null;
        }

        return $videoId;
    }

    /**
     * Validation rule closure: fails with the Indonesian message for non-YouTube links.
     *
     * @return Closure(string, mixed, Closure): void
     */
    public static function rule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || self::embed($value) === null) {
                $fail(self::INVALID_MESSAGE);
            }
        };
    }
}
