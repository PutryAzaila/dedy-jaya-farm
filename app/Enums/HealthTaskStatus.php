<?php

namespace App\Enums;

use Carbon\CarbonInterface;

/**
 * Derived (never stored) status of a health record / scheduled task.
 */
enum HealthTaskStatus: string
{
    case Planned = 'planned';
    case Due = 'due';
    case Overdue = 'overdue';
    case Done = 'done';
    case Skipped = 'skipped';

    /**
     * Number of days ahead (inclusive of today) in which a scheduled task counts as due.
     */
    public const int DUE_WINDOW_DAYS = 3;

    public static function derive(
        ?CarbonInterface $scheduledFor,
        ?CarbonInterface $performedAt,
        ?CarbonInterface $skippedAt,
        CarbonInterface $now,
    ): self {
        if ($performedAt !== null) {
            return self::Done;
        }

        if ($skippedAt !== null) {
            return self::Skipped;
        }

        if ($scheduledFor === null) {
            return self::Done;
        }

        $today = $now->copy()->startOfDay();
        $scheduledDay = $scheduledFor->copy()->startOfDay();

        if ($scheduledDay->lessThan($today)) {
            return self::Overdue;
        }

        if ($scheduledDay->lessThanOrEqualTo($today->copy()->addDays(self::DUE_WINDOW_DAYS))) {
            return self::Due;
        }

        return self::Planned;
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Planned, self::Due, self::Overdue], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Terjadwal',
            self::Due => 'Segera',
            self::Overdue => 'Terlambat',
            self::Done => 'Selesai',
            self::Skipped => 'Dilewati',
        };
    }

    /**
     * Semantic tone token used by UI badges.
     */
    public function color(): string
    {
        return match ($this) {
            self::Planned => 'info',
            self::Due => 'warning',
            self::Overdue => 'danger',
            self::Done => 'success',
            self::Skipped => 'neutral',
        };
    }
}
