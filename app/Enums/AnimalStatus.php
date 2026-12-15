<?php

namespace App\Enums;

/**
 * Lifecycle state of an animal. Transitions are enforced by services; the enum
 * only answers which transitions and public listings a state allows.
 */
enum AnimalStatus: string
{
    case Available = 'available';
    case Booked = 'booked';
    case Sold = 'sold';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Tersedia',
            self::Booked => 'Sudah dipesan',
            self::Sold => 'Terjual',
            self::Archived => 'Diarsipkan',
        };
    }

    /**
     * Semantic tone token used by UI badges (brand, accent, success, warning, danger, info, neutral).
     */
    public function color(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Booked => 'warning',
            self::Sold => 'info',
            self::Archived => 'neutral',
        };
    }

    /**
     * Statuses shown in the default public catalog, in display priority order.
     *
     * @return list<self>
     */
    public static function catalogStatuses(): array
    {
        return [self::Available, self::Booked];
    }

    public function isListedInCatalog(): bool
    {
        return in_array($this, self::catalogStatuses(), true);
    }

    /**
     * Whether the animal page may be opened publicly (sold pages stay as an archive).
     */
    public function isPubliclyAccessible(): bool
    {
        return $this !== self::Archived;
    }

    public function canBeBooked(): bool
    {
        return $this === self::Available;
    }

    public function canBeSold(): bool
    {
        return $this === self::Available || $this === self::Booked;
    }

    public function canBeArchived(): bool
    {
        return $this === self::Available || $this === self::Booked;
    }
}
