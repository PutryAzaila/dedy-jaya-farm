<?php

namespace App\Services\Dashboard;

use App\Enums\AnimalStatus;
use App\Enums\PermissionKey;
use App\Enums\Species;
use App\Models\User;
use App\Repositories\Contracts\DashboardRepository;
use App\Support\IndonesianCalendar;
use Illuminate\Support\Carbon;

/**
 * Stock, activity and (with dashboard.finance) money figures for the dashboard home.
 */
class StatsService
{
    public const int REVENUE_MONTHS = 6;

    public function __construct(private readonly DashboardRepository $dashboard) {}

    /**
     * @return array{stock: array<string, mixed>, activity: array{weights_this_month: int, health_this_month: int}, finance: ?array<string, mixed>}
     */
    public function overview(User $user): array
    {
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        return [
            'stock' => $this->stock(),
            'activity' => [
                'weights_this_month' => $this->dashboard->countWeighingsBetween($monthStart, $monthEnd),
                'health_this_month' => $this->dashboard->countHealthRecordsPerformedBetween($monthStart, $monthEnd),
            ],
            'finance' => $user->can(PermissionKey::DashboardFinance->value) ? $this->finance() : null,
        ];
    }

    /**
     * @return array{
     *     total_active: int,
     *     by_species: list<array{species: Species, available: int, booked: int, total: int}>,
     *     by_status: list<array{status: AnimalStatus, count: int}>,
     * }
     */
    public function stock(): array
    {
        $counts = [];

        foreach ($this->dashboard->animalCountsBySpeciesAndStatus() as $row) {
            $counts[$row['species']][$row['status']] = ($counts[$row['species']][$row['status']] ?? 0) + $row['total'];
        }

        $bySpecies = array_map(function (Species $species) use ($counts): array {
            $available = $counts[$species->value][AnimalStatus::Available->value] ?? 0;
            $booked = $counts[$species->value][AnimalStatus::Booked->value] ?? 0;

            return ['species' => $species, 'available' => $available, 'booked' => $booked, 'total' => $available + $booked];
        }, Species::cases());

        $byStatus = array_map(fn (AnimalStatus $status): array => [
            'status' => $status,
            'count' => array_sum(array_map(fn (array $statuses): int => $statuses[$status->value] ?? 0, $counts)),
        ], AnimalStatus::cases());

        return [
            'total_active' => array_sum(array_column($bySpecies, 'total')),
            'by_species' => $bySpecies,
            'by_status' => $byStatus,
        ];
    }

    /**
     * @return array{
     *     revenue_by_month: list<array{month: string, label: string, total: int, count: int}>,
     *     revenue_total: int,
     *     sales_count: int,
     *     this_month: array{total: int, count: int},
     *     active_down_payment_total: int,
     *     active_bookings_count: int,
     * }
     */
    private function finance(): array
    {
        $from = now()->startOfMonth()->subMonths(self::REVENUE_MONTHS - 1);
        $until = now()->endOfMonth();

        $months = [];

        for ($cursor = $from->copy(); $cursor->lessThanOrEqualTo($until); $cursor->addMonth()) {
            $months[$cursor->format('Y-m')] = [
                'month' => $cursor->format('Y-m'),
                'label' => IndonesianCalendar::monthShort($cursor->month),
                'total' => 0,
                'count' => 0,
            ];
        }

        foreach ($this->dashboard->salesBetween($from, $until) as $sale) {
            $key = Carbon::parse($sale['sold_at'])->format('Y-m');

            if (isset($months[$key])) {
                $months[$key]['total'] += $sale['sale_amount'];
                $months[$key]['count']++;
            }
        }

        $months = array_values($months);
        $current = end($months);
        $downPayments = $this->dashboard->activeDownPayments();

        return [
            'revenue_by_month' => $months,
            'revenue_total' => array_sum(array_column($months, 'total')),
            'sales_count' => array_sum(array_column($months, 'count')),
            'this_month' => ['total' => $current['total'], 'count' => $current['count']],
            'active_down_payment_total' => $downPayments['total'],
            'active_bookings_count' => $downPayments['count'],
        ];
    }
}
