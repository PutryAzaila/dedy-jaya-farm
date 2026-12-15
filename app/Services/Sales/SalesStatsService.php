<?php

namespace App\Services\Sales;

use App\Models\Booking;
use App\Repositories\Contracts\BookingRepository;
use App\Repositories\Contracts\BookingRequestRepository;
use App\Repositories\Contracts\SaleCorrectionRepository;
use App\Repositories\Contracts\SaleRepository;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Read-only booking & sales figures for /dashboard/penjualan, the dashboard home and reports.
 */
class SalesStatsService
{
    /**
     * Bookings due within this many days (or overdue) are highlighted.
     */
    public const int EXPIRING_WITHIN_DAYS = 2;

    private const array MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly BookingRequestRepository $requests,
        private readonly SaleRepository $sales,
        private readonly SaleCorrectionRepository $corrections,
    ) {}

    public function activeBookingsCount(): int
    {
        return $this->bookings->countActive();
    }

    public function activeDownPaymentTotal(): int
    {
        return $this->bookings->sumActiveDownPayments();
    }

    /**
     * Active bookings overdue or due within $days (overdue first), with animal + buyer loaded.
     *
     * @return Collection<int, Booking>
     */
    public function expiringBookings(int $days = self::EXPIRING_WITHIN_DAYS, ?int $limit = null): Collection
    {
        return $this->bookings->activeExpiringBy($this->expiringUntil($days), $limit);
    }

    public function expiringBookingsCount(int $days = self::EXPIRING_WITHIN_DAYS): int
    {
        return $this->bookings->countActiveExpiringBy($this->expiringUntil($days));
    }

    public function expiringUntil(int $days = self::EXPIRING_WITHIN_DAYS): CarbonImmutable
    {
        return CarbonImmutable::today()->addDays($days);
    }

    public function pendingRequestsCount(): int
    {
        return $this->requests->countPending();
    }

    public function salesCount(?CarbonInterface $from = null, ?CarbonInterface $until = null): int
    {
        return $this->sales->count($from, $until);
    }

    public function revenue(?CarbonInterface $from = null, ?CarbonInterface $until = null): int
    {
        return $this->sales->sumAmount($from, $until);
    }

    public function correctionsCount(): int
    {
        return $this->corrections->count();
    }

    /**
     * Revenue per calendar month for the last $months months (current month last), zero-filled.
     *
     * @return list<array{month: string, label: string, total: int, count: int}>
     */
    public function monthlyRevenue(int $months = 6): array
    {
        $first = CarbonImmutable::now()->startOfMonth()->subMonths($months - 1);
        $rows = $this->sales->soldBetween($first, CarbonImmutable::now()->endOfMonth());

        $grouped = $rows->groupBy(fn ($sale): string => $sale->sold_at->format('Y-m'));

        return collect(range(0, $months - 1))
            ->map(function (int $offset) use ($first, $grouped): array {
                $month = $first->addMonths($offset);
                $key = $month->format('Y-m');
                $sales = $grouped->get($key, collect());

                return [
                    'month' => $key,
                    'label' => self::MONTHS[$month->month - 1].' '.$month->year,
                    'total' => (int) $sales->sum('sale_amount'),
                    'count' => $sales->count(),
                ];
            })
            ->all();
    }
}
