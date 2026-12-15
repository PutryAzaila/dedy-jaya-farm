<?php

namespace App\Enums;

/**
 * List filter for the QR page (query value is the Indonesian word shown in the URL).
 */
enum QrTagFilter: string
{
    case All = 'semua';
    case Assigned = 'terpasang';
    case Unassigned = 'kosong';

    public function label(): string
    {
        return match ($this) {
            self::All => 'Semua',
            self::Assigned => 'Terpasang',
            self::Unassigned => 'Kosong',
        };
    }
}
