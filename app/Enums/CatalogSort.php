<?php

namespace App\Enums;

/**
 * Sort options of the public catalog (values are the Indonesian query-string tokens).
 */
enum CatalogSort: string
{
    case Newest = 'terbaru';
    case PriceLowest = 'harga_terendah';
    case PriceHighest = 'harga_tertinggi';
    case Heaviest = 'bobot_terberat';
    case Lightest = 'bobot_teringan';

    public function label(): string
    {
        return match ($this) {
            self::Newest => 'Terbaru datang',
            self::PriceLowest => 'Harga termurah',
            self::PriceHighest => 'Harga termahal',
            self::Heaviest => 'Paling berat',
            self::Lightest => 'Paling ringan',
        };
    }
}
