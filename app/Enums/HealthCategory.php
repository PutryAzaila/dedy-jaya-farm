<?php

namespace App\Enums;

enum HealthCategory: string
{
    case Illness = 'illness';
    case Vaccination = 'vaccination';
    case Medication = 'medication';
    case Care = 'care';
    case Deworming = 'deworming';
    case Vitamin = 'vitamin';

    public function label(): string
    {
        return match ($this) {
            self::Illness => 'Sakit / pemeriksaan',
            self::Vaccination => 'Vaksinasi',
            self::Medication => 'Pengobatan',
            self::Care => 'Perawatan',
            self::Deworming => 'Obat cacing',
            self::Vitamin => 'Vitamin',
        };
    }

    /**
     * Semantic tone token used by UI badges.
     */
    public function color(): string
    {
        return match ($this) {
            self::Illness => 'danger',
            self::Vaccination => 'brand',
            self::Medication => 'warning',
            self::Care => 'success',
            self::Deworming => 'accent',
            self::Vitamin => 'info',
        };
    }
}
