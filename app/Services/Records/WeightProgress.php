<?php

namespace App\Services\Records;

use App\Models\WeightRecord;
use Carbon\CarbonInterface;

/**
 * Pure weight-gain arithmetic over a weighing history (any input order).
 *
 * Per record: change vs the previous weighing (kg), days in between and the average
 * daily gain (ADG, kg/day; null when both were on the same day). Summary: first/latest
 * weighing, total gain, overall ADG and the latest change.
 */
final class WeightProgress
{
    /**
     * @param  list<array{id: int, date: CarbonInterface, kg: float}>  $points  chronological
     */
    private function __construct(private readonly array $points) {}

    /**
     * @param  iterable<WeightRecord>  $records
     */
    public static function fromRecords(iterable $records): self
    {
        $points = [];

        foreach ($records as $record) {
            $points[] = ['id' => (int) $record->id, 'date' => $record->weighed_at->copy()->startOfDay(), 'kg' => (float) $record->weight_kg];
        }

        usort($points, fn (array $a, array $b): int => [$a['date']->getTimestamp(), $a['id']] <=> [$b['date']->getTimestamp(), $b['id']]);

        return new self($points);
    }

    /**
     * @return array{change_kg: float, days: int, adg_kg: ?float}|null
     */
    public function changeFor(int $id): ?array
    {
        foreach ($this->points as $index => $point) {
            if ($point['id'] !== $id) {
                continue;
            }

            return $index === 0 ? null : self::between($this->points[$index - 1], $point);
        }

        return null;
    }

    /**
     * @return array{count: int, first: ?array{id: int, weighed_at: string, weight_kg: float}, latest: ?array{id: int, weighed_at: string, weight_kg: float}, total_gain_kg: ?float, total_days: ?int, adg_kg: ?float, last_change_kg: ?float, last_change_days: ?int}
     */
    public function summary(): array
    {
        $count = count($this->points);

        if ($count === 0) {
            return [
                'count' => 0,
                'first' => null,
                'latest' => null,
                'total_gain_kg' => null,
                'total_days' => null,
                'adg_kg' => null,
                'last_change_kg' => null,
                'last_change_days' => null,
            ];
        }

        $first = $this->points[0];
        $latest = $this->points[$count - 1];
        $total = $count > 1 ? self::between($first, $latest) : null;
        $last = $count > 1 ? self::between($this->points[$count - 2], $latest) : null;

        return [
            'count' => $count,
            'first' => self::describe($first),
            'latest' => self::describe($latest),
            'total_gain_kg' => $total['change_kg'] ?? null,
            'total_days' => $total['days'] ?? null,
            'adg_kg' => $total['adg_kg'] ?? null,
            'last_change_kg' => $last['change_kg'] ?? null,
            'last_change_days' => $last['days'] ?? null,
        ];
    }

    /**
     * @param  array{id: int, date: CarbonInterface, kg: float}  $from
     * @param  array{id: int, date: CarbonInterface, kg: float}  $to
     * @return array{change_kg: float, days: int, adg_kg: ?float}
     */
    private static function between(array $from, array $to): array
    {
        $change = round($to['kg'] - $from['kg'], 2);
        $days = (int) round($from['date']->diffInDays($to['date']));

        return [
            'change_kg' => $change,
            'days' => $days,
            'adg_kg' => $days > 0 ? round($change / $days, 2) : null,
        ];
    }

    /**
     * @param  array{id: int, date: CarbonInterface, kg: float}  $point
     * @return array{id: int, weighed_at: string, weight_kg: float}
     */
    private static function describe(array $point): array
    {
        return ['id' => $point['id'], 'weighed_at' => $point['date']->toDateString(), 'weight_kg' => $point['kg']];
    }
}
