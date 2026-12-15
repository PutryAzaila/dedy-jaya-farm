<?php

namespace App\Enums;

use Carbon\CarbonInterface;

/**
 * Time buckets of the "Kesehatan & Jadwal" overview (records module).
 *
 * Open tasks are bucketed by scheduled_for relative to today; Done holds tasks and
 * history entries performed or skipped in the last DONE_LOOKBACK_DAYS days.
 */
enum HealthTaskGroup: string
{
    case Overdue = 'overdue';
    case Today = 'today';
    case Week = 'week';
    case Upcoming = 'upcoming';
    case Done = 'done';

    public const int WEEK_DAYS = 7;

    public const int DONE_LOOKBACK_DAYS = 30;

    public function label(): string
    {
        return match ($this) {
            self::Overdue => 'Terlambat',
            self::Today => 'Hari ini',
            self::Week => 'Minggu ini',
            self::Upcoming => 'Mendatang',
            self::Done => 'Selesai',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Overdue => 'danger',
            self::Today => 'warning',
            self::Week => 'info',
            self::Upcoming => 'neutral',
            self::Done => 'success',
        };
    }

    /**
     * Inclusive date window [from, to] of scheduled_for for open-task groups (null = unbounded).
     *
     * @return array{0: ?string, 1: ?string}
     */
    public function scheduledWindow(CarbonInterface $today): array
    {
        $day = $today->copy()->startOfDay();

        return match ($this) {
            self::Overdue => [null, $day->copy()->subDay()->toDateString()],
            self::Today => [$day->toDateString(), $day->toDateString()],
            self::Week => [$day->copy()->addDay()->toDateString(), $day->copy()->addDays(self::WEEK_DAYS)->toDateString()],
            self::Upcoming => [$day->copy()->addDays(self::WEEK_DAYS + 1)->toDateString(), null],
            self::Done => [null, null],
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $group): string => $group->value, self::cases());
    }
}
