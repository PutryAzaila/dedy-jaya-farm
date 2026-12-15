<?php

namespace App\Services\Records;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Indonesian formatting for record messages ("14 Desember 2026", "32,5 kg").
 */
final class RecordFormat
{
    public static function date(CarbonInterface|string $date): string
    {
        return Carbon::parse($date)->locale('id')->translatedFormat('j F Y');
    }

    public static function kg(float|string $kg): string
    {
        $formatted = rtrim(rtrim(number_format((float) $kg, 2, ',', '.'), '0'), ',');

        return $formatted.' kg';
    }
}
