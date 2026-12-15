<?php

namespace App\Enums;

/**
 * Livestock species kept by the farm. Carries every species-specific business rule
 * so validation, URLs and qurban eligibility never hard-code per-species numbers.
 */
enum Species: string
{
    case Cow = 'cow';
    case Goat = 'goat';

    public function label(): string
    {
        return match ($this) {
            self::Cow => 'Sapi',
            self::Goat => 'Kambing',
        };
    }

    /**
     * Semantic tone token used by UI badges (brand, accent, success, warning, danger, info, neutral).
     */
    public function color(): string
    {
        return match ($this) {
            self::Cow => 'brand',
            self::Goat => 'accent',
        };
    }

    /**
     * Highest plausible body weight accepted for a weighing record.
     */
    public function maxWeightKg(): int
    {
        return match ($this) {
            self::Cow => 2000,
            self::Goat => 500,
        };
    }

    /**
     * Minimum age (in whole months) for an animal to be eligible for qurban.
     */
    public function qurbanMinAgeMonths(): int
    {
        return match ($this) {
            self::Cow => 24,
            self::Goat => 12,
        };
    }

    /**
     * First segment of the public URL, e.g. /sapi/{slug}.
     */
    public function urlPrefix(): string
    {
        return match ($this) {
            self::Cow => 'sapi',
            self::Goat => 'kambing',
        };
    }

    public static function fromUrlPrefix(string $prefix): ?self
    {
        foreach (self::cases() as $species) {
            if ($species->urlPrefix() === $prefix) {
                return $species;
            }
        }

        return null;
    }
}
