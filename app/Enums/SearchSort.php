<?php

namespace App\Enums;

/**
 * Sort intent read from search words ("murah", "termahal", "gede", "terbaru").
 */
enum SearchSort: string
{
    case PriceAsc = 'price_asc';
    case PriceDesc = 'price_desc';
    case WeightDesc = 'weight_desc';
    case WeightAsc = 'weight_asc';
    case Newest = 'newest';

    public function label(): string
    {
        return match ($this) {
            self::PriceAsc => 'Termurah dulu',
            self::PriceDesc => 'Termahal dulu',
            self::WeightDesc => 'Terberat dulu',
            self::WeightAsc => 'Teringan dulu',
            self::Newest => 'Terbaru dulu',
        };
    }
}
