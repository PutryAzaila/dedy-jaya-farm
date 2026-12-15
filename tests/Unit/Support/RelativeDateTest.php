<?php

namespace Tests\Unit\Support;

use App\Support\RelativeDate;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * QA (revision 3 follow-up): public animal pages said "ditimbang 19 jam yang lalu" for a weighing dated today.
 * Weights and health records only have a date, so the relative label counts whole calendar days.
 */
class RelativeDateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2026, 12, 15, 19, 30));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function labels(): array
    {
        return [
            'today, never hours' => ['2026-12-15', 'hari ini'],
            'yesterday' => ['2026-12-14', 'kemarin'],
            'days' => ['2026-12-12', '3 hari yang lalu'],
            'weeks' => ['2026-12-01', '2 minggu yang lalu'],
            'months' => ['2026-09-10', '3 bulan yang lalu'],
            'years' => ['2024-11-01', '2 tahun yang lalu'],
            'tomorrow' => ['2026-12-16', 'besok'],
            'future days' => ['2026-12-20', '5 hari lagi'],
            'datetime string uses its date' => ['2026-12-15 00:00:00', 'hari ini'],
        ];
    }

    #[DataProvider('labels')]
    public function test_labels_count_whole_calendar_days(string $date, string $expected): void
    {
        $this->assertSame($expected, RelativeDate::days($date));
    }

    public function test_empty_values_have_no_label(): void
    {
        $this->assertNull(RelativeDate::days(null));
        $this->assertNull(RelativeDate::days(''));
    }
}
