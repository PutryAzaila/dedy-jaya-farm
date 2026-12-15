<?php

namespace App\Enums;

enum ArchiveReason: string
{
    case Died = 'mati';
    case Slaughtered = 'dipotong';
    case Other = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Died => 'Mati',
            self::Slaughtered => 'Dipotong',
            self::Other => 'Lainnya',
        };
    }

    /**
     * Semantic tone token used by UI badges.
     */
    public function color(): string
    {
        return match ($this) {
            self::Died => 'danger',
            self::Slaughtered => 'neutral',
            self::Other => 'neutral',
        };
    }
}
