<?php

namespace App\Support\Qr;

/**
 * Pure helper for the short, human-readable QR codes (prefix + zero-padded number, e.g. Q001).
 *
 * The next code follows the highest existing number (not the count), so deleted or custom
 * codes never cause a collision. Codes that do not follow the pattern (custom codes such as
 * "KANDANG-1") are ignored when computing the next number.
 */
final readonly class QrCodeSequence
{
    /**
     * Longest number that still counts as part of the sequence; longer custom codes (e.g. "Q99999999999")
     * are ignored so they can never push the next code past PHP_INT_MAX or 20 characters.
     */
    public const int MAX_SEQUENCE_DIGITS = 9;

    public function __construct(
        private string $prefix = 'Q',
        private int $minDigits = 3,
    ) {}

    /**
     * Uppercase, without any whitespace: what a person typed becomes the stored form.
     */
    public static function normalize(string $code): string
    {
        return mb_strtoupper((string) preg_replace('/\s+/u', '', $code));
    }

    public function format(int $number): string
    {
        return $this->prefix.str_pad((string) $number, $this->minDigits, '0', STR_PAD_LEFT);
    }

    /**
     * Sequence number of a code that follows the pattern, otherwise null.
     */
    public function numberOf(string $code): ?int
    {
        $pattern = '/^'.preg_quote(mb_strtoupper($this->prefix), '/').'(\d{1,'.self::MAX_SEQUENCE_DIGITS.'})$/';

        if (preg_match($pattern, self::normalize($code), $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    /**
     * @param  iterable<string>  $existingCodes
     */
    public function next(iterable $existingCodes): string
    {
        return $this->nextMany($existingCodes, 1)[0];
    }

    /**
     * @param  iterable<string>  $existingCodes
     * @return list<string>
     */
    public function nextMany(iterable $existingCodes, int $count): array
    {
        $highest = 0;

        foreach ($existingCodes as $code) {
            $highest = max($highest, $this->numberOf($code) ?? 0);
        }

        return array_map(fn (int $offset): string => $this->format($highest + $offset), range(1, max(1, $count)));
    }
}
