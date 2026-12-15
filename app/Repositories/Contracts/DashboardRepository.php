<?php

namespace App\Repositories\Contracts;

use App\Models\Animal;
use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\HealthRecord;
use App\Repositories\Eloquent\EloquentDashboardRepository;
use Carbon\CarbonInterface;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Support\Collection;

/**
 * Read-only queries behind the dashboard "Hari ini", statistics and reports.
 * "Active" animals are available or booked and not soft-deleted.
 */
#[Bind(EloquentDashboardRepository::class)]
interface DashboardRepository
{
    /**
     * Open (not done, not skipped) health tasks of active animals scheduled within the date range.
     *
     * @return Collection<int, HealthRecord>
     */
    public function openHealthTasks(?CarbonInterface $from, CarbonInterface $until, int $limit): Collection;

    public function countOpenHealthTasks(?CarbonInterface $from, CarbonInterface $until): int;

    /**
     * Active animals without a weighing on or after $since (never weighed first, then oldest weighing).
     * Each animal carries `weight_records_max_weighed_at`.
     *
     * @return Collection<int, Animal>
     */
    public function animalsNotWeighedSince(CarbonInterface $since, int $limit): Collection;

    public function countAnimalsNotWeighedSince(CarbonInterface $since): int;

    /**
     * Active bookings (not cancelled, not converted) whose expiry date is on or before $until.
     *
     * @return Collection<int, Booking>
     */
    public function bookingsExpiringBy(CarbonInterface $until, int $limit): Collection;

    public function countBookingsExpiringBy(CarbonInterface $until): int;

    /**
     * @return Collection<int, BookingRequest>
     */
    public function pendingBookingRequests(int $limit): Collection;

    public function countPendingBookingRequests(): int;

    public function hasAnyAnimal(): bool;

    public function hasAnyQrAssignment(): bool;

    /**
     * Number of non-deleted animals per species and status.
     *
     * @return list<array{species: string, status: string, total: int}>
     */
    public function animalCountsBySpeciesAndStatus(): array;

    /**
     * Sales (amount, date, species) within the range, oldest first.
     *
     * @return list<array{sold_at: string, sale_amount: int, species: string}>
     */
    public function salesBetween(CarbonInterface $from, CarbonInterface $until): array;

    public function firstSaleDate(): ?CarbonInterface;

    /**
     * Sum and number of active bookings on animals that are still booked.
     *
     * @return array{total: int, count: int}
     */
    public function activeDownPayments(): array;

    public function countWeighingsBetween(CarbonInterface $from, CarbonInterface $until): int;

    public function countHealthRecordsPerformedBetween(CarbonInterface $from, CarbonInterface $until): int;

    /**
     * Health tasks of non-deleted animals that were scheduled within the range.
     *
     * @return list<array{scheduled_for: string, performed_at: ?string, skipped_at: ?string}>
     */
    public function scheduledHealthTasksBetween(CarbonInterface $from, CarbonInterface $until): array;
}
