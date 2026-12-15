<?php

namespace App\Services\Dashboard;

use App\Enums\Species;
use App\Repositories\Contracts\DashboardRepository;
use App\Support\IndonesianCalendar;
use Illuminate\Support\Carbon;

/**
 * Yearly summary for the "Laporan" page: sales per month, current stock and
 * how well scheduled health tasks were followed.
 */
class ReportService
{
    public function __construct(
        private readonly DashboardRepository $dashboard,
        private readonly StatsService $stats,
    ) {}

    /**
     * @return array{
     *     year: int,
     *     available_years: list<int>,
     *     sales_by_month: list<array{month: string, label: string, count: int, total: int, cow_total: int, goat_total: int}>,
     *     totals: array{count: int, total: int, average: int},
     *     stock: array<string, mixed>,
     *     health: array{scheduled: int, on_time: int, late: int, skipped: int, overdue: int, compliance_percent: ?int},
     *     generated_at: string,
     * }
     */
    public function forYear(int $year): array
    {
        $from = Carbon::create($year)->startOfYear();
        $until = $from->copy()->endOfYear();

        $sales = $this->salesByMonth($year, $from, $until);
        $count = array_sum(array_column($sales, 'count'));
        $total = array_sum(array_column($sales, 'total'));

        return [
            'year' => $year,
            'available_years' => $this->availableYears(),
            'sales_by_month' => $sales,
            'totals' => ['count' => $count, 'total' => $total, 'average' => $count > 0 ? intdiv($total, $count) : 0],
            'stock' => $this->stats->stock(),
            'health' => $this->healthCompliance($from, $until->lessThan(now()) ? $until : now()->endOfDay()),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @return list<int>
     */
    public function availableYears(): array
    {
        $current = now()->year;
        $first = $this->dashboard->firstSaleDate()?->year ?? $current;

        return range($current, min($first, $current));
    }

    /**
     * @return list<array{month: string, label: string, count: int, total: int, cow_total: int, goat_total: int}>
     */
    private function salesByMonth(int $year, Carbon $from, Carbon $until): array
    {
        $months = [];

        foreach (range(1, 12) as $month) {
            $months[$month] = [
                'month' => sprintf('%d-%02d', $year, $month),
                'label' => IndonesianCalendar::month($month),
                'count' => 0,
                'total' => 0,
                'cow_total' => 0,
                'goat_total' => 0,
            ];
        }

        foreach ($this->dashboard->salesBetween($from, $until) as $sale) {
            $month = Carbon::parse($sale['sold_at'])->month;
            $months[$month]['count']++;
            $months[$month]['total'] += $sale['sale_amount'];
            $months[$month][$sale['species'] === Species::Cow->value ? 'cow_total' : 'goat_total'] += $sale['sale_amount'];
        }

        return array_values($months);
    }

    /**
     * Tasks scheduled up to today: done on/before the scheduled date = on time, after = late.
     * Compliance = done (on time + late) / scheduled.
     *
     * @return array{scheduled: int, on_time: int, late: int, skipped: int, overdue: int, compliance_percent: ?int}
     */
    private function healthCompliance(Carbon $from, Carbon $until): array
    {
        $result = ['scheduled' => 0, 'on_time' => 0, 'late' => 0, 'skipped' => 0, 'overdue' => 0];
        $today = now()->toDateString();

        foreach ($this->dashboard->scheduledHealthTasksBetween($from, $until) as $task) {
            $result['scheduled']++;

            match (true) {
                $task['performed_at'] !== null => $task['performed_at'] <= $task['scheduled_for'] ? $result['on_time']++ : $result['late']++,
                $task['skipped_at'] !== null => $result['skipped']++,
                $task['scheduled_for'] < $today => $result['overdue']++,
                default => $result['scheduled']--, // due today, not late yet
            };
        }

        $result['compliance_percent'] = $result['scheduled'] > 0
            ? (int) round(($result['on_time'] + $result['late']) / $result['scheduled'] * 100)
            : null;

        return $result;
    }
}
