<?php

namespace App\Enums;

/**
 * Printable QR label sizes on an A4 sheet.
 */
enum QrLabelSize: string
{
    case Small = 'kecil';
    case Large = 'besar';

    public function label(): string
    {
        return match ($this) {
            self::Small => 'Kecil 5 × 7 cm (8 per kertas)',
            self::Large => 'Besar 7 × 10 cm (4 per kertas)',
        };
    }

    public function perSheet(): int
    {
        return match ($this) {
            self::Small => 8,
            self::Large => 4,
        };
    }

    /**
     * Label width and height in millimetres.
     *
     * @return array{width: int, height: int}
     */
    public function dimensions(): array
    {
        return match ($this) {
            self::Small => ['width' => 50, 'height' => 70],
            self::Large => ['width' => 70, 'height' => 100],
        };
    }

    /**
     * Printed QR symbol size in millimetres (at least 35 mm so phones scan it easily).
     */
    public function qrSizeMm(): int
    {
        return match ($this) {
            self::Small => 38,
            self::Large => 56,
        };
    }
}
