<?php

namespace App\Support;

/**
 * Normalizes WhatsApp numbers to international digits (e.g. 6281234567890), the form
 * stored in the database and used by wa.me links.
 */
final class WhatsappNumber
{
    private const int MIN_DIGITS = 9;

    private const int MAX_DIGITS = 15;

    public static function normalize(string $number): ?string
    {
        $digits = preg_replace('/\D+/', '', $number) ?? '';

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        $length = strlen($digits);

        if ($length < self::MIN_DIGITS || $length > self::MAX_DIGITS) {
            return null;
        }

        return $digits;
    }

    /**
     * Human friendly format: Indonesian numbers as 0812-3456-7890, others as +<digits>.
     */
    public static function display(string $normalized): string
    {
        if (! str_starts_with($normalized, '62')) {
            return '+'.$normalized;
        }

        $local = '0'.substr($normalized, 2);

        return implode('-', array_filter([
            substr($local, 0, 4),
            substr($local, 4, 4),
            substr($local, 8),
        ], fn (string $part): bool => $part !== ''));
    }

    public static function link(string $normalized, ?string $message = null): string
    {
        $url = 'https://wa.me/'.$normalized;

        if ($message !== null && $message !== '') {
            $url .= '?text='.rawurlencode($message);
        }

        return $url;
    }
}
