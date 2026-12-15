<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Relative label for date-only values (weighings, health records): whole calendar days, so a record dated
 * today reads "hari ini", never "19 jam yang lalu".
 */
final class RelativeDate
{
    public static function days(DateTimeInterface|string|null $date): ?string
    {
        if ($date === null || $date === '') {
            return null;
        }

        $day = Carbon::parse($date)->startOfDay();
        $days = (int) Carbon::today()->diffInDays($day, false);

        return match (true) {
            $days === 0 => 'hari ini',
            $days === -1 => 'kemarin',
            $days === 1 => 'besok',
            $days > 1 => "{$days} hari lagi",
            default => self::ago(-$days),
        };
    }

    private static function ago(int $days): string
    {
        return match (true) {
            $days < 7 => "{$days} hari yang lalu",
            $days < 30 => intdiv($days, 7).' minggu yang lalu',
            $days < 365 => intdiv($days, 30).' bulan yang lalu',
            default => intdiv($days, 365).' tahun yang lalu',
        };
    }
}
