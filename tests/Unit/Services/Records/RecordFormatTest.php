<?php

namespace Tests\Unit\Services\Records;

use App\Services\Records\RecordFormat;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RecordFormatTest extends TestCase
{
    public function test_dates_are_written_in_indonesian(): void
    {
        $this->assertSame('14 Desember 2026', RecordFormat::date('2026-12-14'));
        $this->assertSame('1 Januari 2027', RecordFormat::date(Carbon::parse('2027-01-01 08:00')));
    }

    /**
     * @return array<string, array{float|string, string}>
     */
    public static function weights(): array
    {
        return [
            'whole number' => [320, '320 kg'],
            'one decimal' => [32.5, '32,5 kg'],
            'two decimals' => ['32.25', '32,25 kg'],
            'trailing zeros dropped' => ['300.00', '300 kg'],
            'thousands separator' => [1250.5, '1.250,5 kg'],
            'rounded to two decimals' => [10.006, '10,01 kg'],
        ];
    }

    #[DataProvider('weights')]
    public function test_weights_use_comma_decimals_without_trailing_zeros(float|string $kg, string $expected): void
    {
        $this->assertSame($expected, RecordFormat::kg($kg));
    }
}
