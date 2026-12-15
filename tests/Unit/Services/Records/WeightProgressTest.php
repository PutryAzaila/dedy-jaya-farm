<?php

namespace Tests\Unit\Services\Records;

use App\Models\WeightRecord;
use App\Services\Records\WeightProgress;
use Tests\TestCase;

class WeightProgressTest extends TestCase
{
    private function record(int $id, string $date, float $kg): WeightRecord
    {
        return (new WeightRecord)->forceFill(['id' => $id, 'weighed_at' => $date, 'weight_kg' => $kg]);
    }

    public function test_empty_history_has_an_empty_summary(): void
    {
        $progress = WeightProgress::fromRecords([]);

        $this->assertSame([
            'count' => 0,
            'first' => null,
            'latest' => null,
            'total_gain_kg' => null,
            'total_days' => null,
            'adg_kg' => null,
            'last_change_kg' => null,
            'last_change_days' => null,
        ], $progress->summary());
    }

    public function test_single_record_has_no_change(): void
    {
        $progress = WeightProgress::fromRecords([$this->record(1, '2026-12-01', 310)]);

        $this->assertNull($progress->changeFor(1));
        $summary = $progress->summary();
        $this->assertSame(1, $summary['count']);
        $this->assertSame(['id' => 1, 'weighed_at' => '2026-12-01', 'weight_kg' => 310.0], $summary['latest']);
        $this->assertNull($summary['adg_kg']);
        $this->assertNull($summary['last_change_kg']);
    }

    public function test_changes_and_average_daily_gain_are_computed_in_date_order_regardless_of_input_order(): void
    {
        $progress = WeightProgress::fromRecords([
            $this->record(3, '2026-12-11', 321.5),
            $this->record(1, '2026-11-01', 300),
            $this->record(2, '2026-12-01', 315),
        ]);

        $this->assertSame(['change_kg' => 15.0, 'days' => 30, 'adg_kg' => 0.5], $progress->changeFor(2));
        $this->assertSame(['change_kg' => 6.5, 'days' => 10, 'adg_kg' => 0.65], $progress->changeFor(3));
        $this->assertNull($progress->changeFor(1));

        $summary = $progress->summary();
        $this->assertSame(3, $summary['count']);
        $this->assertSame('2026-11-01', $summary['first']['weighed_at']);
        $this->assertSame(321.5, $summary['latest']['weight_kg']);
        $this->assertSame(21.5, $summary['total_gain_kg']);
        $this->assertSame(40, $summary['total_days']);
        $this->assertSame(0.54, $summary['adg_kg']);
        $this->assertSame(6.5, $summary['last_change_kg']);
        $this->assertSame(10, $summary['last_change_days']);
    }

    public function test_weight_loss_is_negative(): void
    {
        $progress = WeightProgress::fromRecords([
            $this->record(1, '2026-12-01', 40),
            $this->record(2, '2026-12-05', 38),
        ]);

        $this->assertSame(['change_kg' => -2.0, 'days' => 4, 'adg_kg' => -0.5], $progress->changeFor(2));
    }

    public function test_same_day_records_have_no_daily_gain(): void
    {
        $progress = WeightProgress::fromRecords([
            $this->record(1, '2026-12-01', 40),
            $this->record(2, '2026-12-01', 41),
        ]);

        $this->assertSame(['change_kg' => 1.0, 'days' => 0, 'adg_kg' => null], $progress->changeFor(2));
        $this->assertNull($progress->summary()['adg_kg']);
    }
}
