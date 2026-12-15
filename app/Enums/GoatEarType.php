<?php

namespace App\Enums;

/**
 * Ear shape of a goat; a practical identifying trait (e.g. PE goats have long drooping ears).
 */
enum GoatEarType: string
{
    case Drooping = 'menggantung';
    case Erect = 'tegak';
    case Short = 'pendek';

    public function label(): string
    {
        return match ($this) {
            self::Drooping => 'Panjang menggantung',
            self::Erect => 'Tegak',
            self::Short => 'Pendek',
        };
    }
}
