<?php

namespace App\Enums;

enum Gender: string
{
    case Male = 'jantan';
    case Female = 'betina';

    public function label(): string
    {
        return match ($this) {
            self::Male => 'Jantan',
            self::Female => 'Betina',
        };
    }

    /**
     * Semantic tone token used by UI badges.
     */
    public function color(): string
    {
        return match ($this) {
            self::Male => 'info',
            self::Female => 'accent',
        };
    }
}
