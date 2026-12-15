<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Fixed Indonesian month/day names (independent of the installed Carbon translations,
 * so labels such as "Agu" stay stable for charts and reports).
 */
final class IndonesianCalendar
{
    private const array MONTHS = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    private const array MONTHS_SHORT = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];

    private const array DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    public static function month(int $month): string
    {
        return self::MONTHS[$month];
    }

    public static function monthShort(int $month): string
    {
        return self::MONTHS_SHORT[$month];
    }

    public static function dayName(CarbonInterface $date): string
    {
        return self::DAYS[$date->dayOfWeek];
    }

    /**
     * e.g. "Senin, 14 Desember 2026".
     */
    public static function longDate(CarbonInterface $date): string
    {
        return self::dayName($date).', '.$date->day.' '.self::month($date->month).' '.$date->year;
    }
}
