<?php

namespace App\Repositories\Eloquent;

use App\Enums\AnimalStatus;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\HealthRecord;
use App\Models\QrTagAssignment;
use App\Models\Sale;
use App\Models\WeightRecord;
use App\Repositories\Contracts\DashboardRepository;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class EloquentDashboardRepository implements DashboardRepository
{
    /**
     * @var list<string>
     */
    private const array ACTIVE_STATUSES = [AnimalStatus::Available->value, AnimalStatus::Booked->value];

    /**
     * @return Collection<int, HealthRecord>
     */
    public function openHealthTasks(?CarbonInterface $from, CarbonInterface $until, int $limit): Collection
    {
        return $this->openHealthTasksQuery($from, $until)
            ->with(['animal.coverPhoto'])
            ->orderBy('scheduled_for')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    public function countOpenHealthTasks(?CarbonInterface $from, CarbonInterface $until): int
    {
        return $this->openHealthTasksQuery($from, $until)->count();
    }

    /**
     * @return Collection<int, Animal>
     */
    public function animalsNotWeighedSince(CarbonInterface $since, int $limit): Collection
    {
        return $this->notWeighedQuery($since)
            ->withMax('weightRecords', 'weighed_at')
            ->with('coverPhoto')
            ->orderBy('weight_records_max_weighed_at')
            ->orderBy('arrived_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    public function countAnimalsNotWeighedSince(CarbonInterface $since): int
    {
        return $this->notWeighedQuery($since)->count();
    }

    /**
     * @return Collection<int, Booking>
     */
    public function bookingsExpiringBy(CarbonInterface $until, int $limit): Collection
    {
        return $this->expiringBookingsQuery($until)
            ->with(['animal.coverPhoto', 'buyer'])
            ->orderBy('expires_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    public function countBookingsExpiringBy(CarbonInterface $until): int
    {
        return $this->expiringBookingsQuery($until)->count();
    }

    /**
     * @return Collection<int, BookingRequest>
     */
    public function pendingBookingRequests(int $limit): Collection
    {
        return $this->pendingBookingRequestsQuery()
            ->with(['animal.coverPhoto', 'buyer'])
            ->latest()
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function countPendingBookingRequests(): int
    {
        return $this->pendingBookingRequestsQuery()->count();
    }

    public function hasAnyAnimal(): bool
    {
        return Animal::query()->exists();
    }

    public function hasAnyQrAssignment(): bool
    {
        return QrTagAssignment::query()->exists();
    }

    /**
     * @return list<array{species: string, status: string, total: int}>
     */
    public function animalCountsBySpeciesAndStatus(): array
    {
        return Animal::query()
            ->toBase()
            ->select(['species', 'status'])
            ->selectRaw('count(*) as total')
            ->whereNull('deleted_at')
            ->groupBy('species', 'status')
            ->get()
            ->map(fn (object $row): array => [
                'species' => (string) $row->species,
                'status' => (string) $row->status,
                'total' => (int) $row->total,
            ])
            ->all();
    }

    /**
     * @return list<array{sold_at: string, sale_amount: int, species: string}>
     */
    public function salesBetween(CarbonInterface $from, CarbonInterface $until): array
    {
        return Sale::query()
            ->toBase()
            ->join('animals', 'animals.id', '=', 'sales.animal_id')
            ->whereBetween('sales.sold_at', [$from, $until])
            ->orderBy('sales.sold_at')
            ->get(['sales.sold_at', 'sales.sale_amount', 'animals.species'])
            ->map(fn (object $row): array => [
                'sold_at' => (string) $row->sold_at,
                'sale_amount' => (int) $row->sale_amount,
                'species' => (string) $row->species,
            ])
            ->all();
    }

    public function firstSaleDate(): ?CarbonInterface
    {
        $first = Sale::query()->min('sold_at');

        return $first === null ? null : Carbon::parse($first);
    }

    /**
     * @return array{total: int, count: int}
     */
    public function activeDownPayments(): array
    {
        $row = Booking::query()
            ->active()
            ->whereHas('animal', fn (Builder $query) => $query
                ->whereNull('animals.deleted_at')
                ->where('status', AnimalStatus::Booked->value))
            ->toBase()
            ->selectRaw('coalesce(sum(down_payment), 0) as total, count(*) as aggregate_count')
            ->first();

        return ['total' => (int) $row->total, 'count' => (int) $row->aggregate_count];
    }

    public function countWeighingsBetween(CarbonInterface $from, CarbonInterface $until): int
    {
        return WeightRecord::query()
            ->whereDate('weighed_at', '>=', $from->toDateString())
            ->whereDate('weighed_at', '<=', $until->toDateString())
            ->count();
    }

    public function countHealthRecordsPerformedBetween(CarbonInterface $from, CarbonInterface $until): int
    {
        return HealthRecord::query()
            ->whereDate('performed_at', '>=', $from->toDateString())
            ->whereDate('performed_at', '<=', $until->toDateString())
            ->count();
    }

    /**
     * @return list<array{scheduled_for: string, performed_at: ?string, skipped_at: ?string}>
     */
    public function scheduledHealthTasksBetween(CarbonInterface $from, CarbonInterface $until): array
    {
        return HealthRecord::query()
            ->whereDate('scheduled_for', '>=', $from->toDateString())
            ->whereDate('scheduled_for', '<=', $until->toDateString())
            ->whereHas('animal', fn (Builder $query) => $query->whereNull('animals.deleted_at'))
            ->get(['scheduled_for', 'performed_at', 'skipped_at'])
            ->map(fn (HealthRecord $record): array => [
                'scheduled_for' => $record->scheduled_for->toDateString(),
                'performed_at' => $record->performed_at?->toDateString(),
                'skipped_at' => $record->skipped_at?->toDateString(),
            ])
            ->all();
    }

    /**
     * @return Builder<HealthRecord>
     */
    private function openHealthTasksQuery(?CarbonInterface $from, CarbonInterface $until): Builder
    {
        return HealthRecord::query()
            ->openTasks()
            ->when($from, fn (Builder $query) => $query->whereDate('scheduled_for', '>=', $from->toDateString()))
            ->whereDate('scheduled_for', '<=', $until->toDateString())
            ->whereHas('animal', fn (Builder $query) => $this->constrainToActive($query));
    }

    /**
     * @return Builder<Animal>
     */
    private function notWeighedQuery(CarbonInterface $since): Builder
    {
        return Animal::query()
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->whereDoesntHave('weightRecords', fn (Builder $query) => $query->whereDate('weighed_at', '>=', $since->toDateString()));
    }

    /**
     * Pending requests whose animal still exists (a request on a deleted animal cannot be answered).
     *
     * @return Builder<BookingRequest>
     */
    private function pendingBookingRequestsQuery(): Builder
    {
        return BookingRequest::query()
            ->pending()
            ->whereHas('animal', fn (Builder $animal) => $animal->withoutTrashed());
    }

    /**
     * @return Builder<Booking>
     */
    private function expiringBookingsQuery(CarbonInterface $until): Builder
    {
        return Booking::query()
            ->active()
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '<=', $until->toDateString())
            ->whereHas('animal', fn (Builder $query) => $query->whereNull('animals.deleted_at'));
    }

    /**
     * @param  Builder<Animal>  $query
     */
    private function constrainToActive(Builder $query): void
    {
        $query->whereNull('animals.deleted_at')->whereIn('animals.status', self::ACTIVE_STATUSES);
    }
}
