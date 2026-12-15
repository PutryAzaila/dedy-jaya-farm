<?php

namespace App\Repositories\Eloquent;

use App\Data\CatalogFilters;
use App\Enums\AnimalStatus;
use App\Enums\CatalogSort;
use App\Enums\Species;
use App\Models\Animal;
use App\Models\Breed;
use App\Models\HealthRecord;
use App\Models\WeightRecord;
use App\Repositories\Contracts\PublicCatalogRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

class EloquentPublicCatalogRepository implements PublicCatalogRepository
{
    /** Relations every animal card needs (avoids lazy loading in strict mode). */
    public const array CARD_RELATIONS = ['breed', 'coverPhoto', 'latestWeightRecord'];

    /** Public health columns (cost is never selected). */
    private const array HEALTH_COLUMNS = [
        'id', 'animal_id', 'category', 'title', 'description', 'scheduled_for', 'performed_at', 'skipped_at',
        'product_or_dose', 'vet_name', 'is_public', 'youtube_url', 'created_at', 'updated_at',
    ];

    public function paginate(CatalogFilters $filters, string $path): LengthAwarePaginator
    {
        $query = Animal::query()
            ->select('animals.*')
            ->addSelect(['latest_weight_kg' => $this->latestWeightSubquery()])
            ->with(self::CARD_RELATIONS)
            ->where('is_published', true);

        $statuses = $filters->status !== null
            ? [$filters->status->value]
            : array_map(fn (AnimalStatus $status): string => $status->value, AnimalStatus::catalogStatuses());

        $query->whereIn('status', $statuses)
            ->when($filters->species, fn (Builder $q, Species $species) => $q->where('species', $species->value))
            ->when($filters->breed, fn (Builder $q, string $breed) => $q->whereHas('breed', fn (Builder $b) => $b->where('slug', $breed)))
            ->when($filters->gender, fn (Builder $q) => $q->where('gender', $filters->gender->value))
            ->when($filters->priceMin !== null, fn (Builder $q) => $q->whereRaw('coalesce(price_max, price_min) >= ?', [$filters->priceMin]))
            ->when($filters->priceMax !== null, fn (Builder $q) => $q->whereRaw('coalesce(price_min, price_max) <= ?', [$filters->priceMax]))
            ->when($filters->weightMin !== null, fn (Builder $q) => $q->where($this->latestWeightSubquery(), '>=', $filters->weightMin))
            ->when($filters->weightMax !== null, fn (Builder $q) => $q->where($this->latestWeightSubquery(), '<=', $filters->weightMax))
            ->when($filters->qurban, fn (Builder $q) => $this->whereQurbanEligible($q));

        $query->orderByRaw(
            'case when status = ? then 0 when status = ? then 1 else 2 end',
            [AnimalStatus::Available->value, AnimalStatus::Booked->value],
        );

        match ($filters->sort) {
            CatalogSort::PriceLowest => $query->orderByRaw('coalesce(price_min, price_max) is null')
                ->orderByRaw('coalesce(price_min, price_max) asc'),
            CatalogSort::PriceHighest => $query->orderByRaw('coalesce(price_max, price_min) is null')
                ->orderByRaw('coalesce(price_max, price_min) desc'),
            CatalogSort::Heaviest => $query->orderByRaw('latest_weight_kg is null')->orderByDesc('latest_weight_kg'),
            CatalogSort::Lightest => $query->orderByRaw('latest_weight_kg is null')->orderBy('latest_weight_kg'),
            CatalogSort::Newest => null,
        };

        if ($filters->status === AnimalStatus::Sold) {
            $query->orderByRaw('(select max(sales.sold_at) from sales where sales.animal_id = animals.id) desc');
        }

        return $query->orderByDesc('arrived_at')
            ->orderByDesc('id')
            ->paginate($filters->perPage)
            ->withPath($path);
    }

    public function findVisibleBySlug(string $slug): ?Animal
    {
        return Animal::query()
            ->publiclyVisible()
            ->where('slug', $slug)
            ->with(['breed', 'cow', 'goat', 'photos', 'coverPhoto', 'latestWeightRecord'])
            ->first();
    }

    public function weightRecords(Animal $animal): Collection
    {
        return $animal->weightRecords()
            ->orderBy('weighed_at')
            ->orderBy('id')
            ->get();
    }

    public function publicHealthRecords(Animal $animal): Collection
    {
        $records = $animal->healthRecords()
            ->select(self::HEALTH_COLUMNS)
            ->publiclyVisible()
            ->whereNull('skipped_at')
            ->where(fn (Builder $q) => $q->whereNotNull('performed_at')
                ->orWhereDate('scheduled_for', '>=', now()->toDateString()))
            ->get();

        [$upcoming, $history] = $records->partition(
            fn (HealthRecord $record): bool => $record->performed_at === null && $record->scheduled_for !== null,
        );

        return $upcoming->sortBy(fn (HealthRecord $record): string => $record->scheduled_for->toDateString().'-'.$record->id)
            ->concat($history->sortByDesc(fn (HealthRecord $record): string => ($record->performed_at ?? $record->scheduled_for ?? $record->created_at)->toDateString().'-'.str_pad((string) $record->id, 10, '0', STR_PAD_LEFT)))
            ->values();
    }

    public function availableByIds(array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        $animals = Animal::query()
            ->with(self::CARD_RELATIONS)
            ->where('is_published', true)
            ->withStatus(AnimalStatus::Available)
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        return collect($ids)
            ->map(fn (int $id): ?Animal => $animals->get($id))
            ->filter()
            ->values();
    }

    public function newestAvailable(int $limit): Collection
    {
        return Animal::query()
            ->with(self::CARD_RELATIONS)
            ->where('is_published', true)
            ->withStatus(AnimalStatus::Available)
            ->orderByDesc('arrived_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function similar(Animal $animal, int $limit): Collection
    {
        return Animal::query()
            ->with(self::CARD_RELATIONS)
            ->listedInCatalog()
            ->ofSpecies($animal->species)
            ->whereKeyNot($animal->id)
            ->orderByRaw('case when breed_id = ? then 0 else 1 end', [$animal->breed_id ?? 0])
            ->catalogOrder()
            ->limit($limit)
            ->get();
    }

    public function breeds(?Species $species): Collection
    {
        return Breed::query()
            ->when($species, fn (Builder $q, Species $value) => $q->ofSpecies($value))
            ->withCount(['animals as available_count' => fn (Builder $q) => $q->listedInCatalog()])
            ->orderBy('species')
            ->ordered()
            ->get();
    }

    public function stats(): array
    {
        $available = Animal::query()
            ->where('is_published', true)
            ->withStatus(AnimalStatus::Available)
            ->selectRaw('species, count(*) as total')
            ->groupBy('species')
            ->pluck('total', 'species');

        $visibleIds = Animal::query()->publiclyVisible()->select('id');

        return [
            'available' => (int) $available->sum(),
            'cows' => (int) ($available[Species::Cow->value] ?? 0),
            'goats' => (int) ($available[Species::Goat->value] ?? 0),
            'weight_records' => WeightRecord::query()->whereIn('animal_id', $visibleIds)->count(),
            'health_records' => HealthRecord::query()->publiclyVisible()->whereNotNull('performed_at')
                ->whereIn('animal_id', Animal::query()->publiclyVisible()->select('id'))->count(),
            'sold' => Animal::query()->publiclyVisible()->withStatus(AnimalStatus::Sold)->count(),
        ];
    }

    public function sitemapAnimals(): LazyCollection
    {
        return Animal::query()
            ->publiclyVisible()
            ->with('photos')
            ->withMax('weightRecords', 'updated_at')
            ->withMax('healthRecords', 'updated_at')
            ->lazyById(200);
    }

    public function llmsAnimals(bool $withTimeline = false): Collection
    {
        $relations = self::CARD_RELATIONS;

        if ($withTimeline) {
            $relations['weightRecords'] = fn ($q) => $q->orderBy('weighed_at')->orderBy('id');
            $relations['healthRecords'] = fn ($q) => $q->select(self::HEALTH_COLUMNS)->publiclyVisible()->whereNull('skipped_at')
                ->where(fn ($open) => $open->whereNotNull('performed_at')->orWhereDate('scheduled_for', '>=', now()->toDateString()))
                ->orderByRaw('coalesce(performed_at, scheduled_for) desc');
        }

        return Animal::query()
            ->with($relations)
            ->listedInCatalog()
            ->catalogOrder()
            ->get();
    }

    public function latestChange(): ?Carbon
    {
        $value = Animal::query()->publiclyVisible()->max('updated_at');

        return $value === null ? null : Carbon::parse($value);
    }

    /**
     * Latest weighing of the outer animal row (correlated subquery).
     *
     * @return Builder<WeightRecord>
     */
    private function latestWeightSubquery(): Builder
    {
        return WeightRecord::query()
            ->select('weight_kg')
            ->whereColumn('weight_records.animal_id', 'animals.id')
            ->orderByDesc('weighed_at')
            ->orderByDesc('id')
            ->limit(1);
    }

    /**
     * Manual override wins; otherwise old enough for the species (qurban rule in Species).
     *
     * @param  Builder<Animal>  $query
     */
    private function whereQurbanEligible(Builder $query): void
    {
        $query->where(function (Builder $q): void {
            $q->where('qurban_override', true)
                ->orWhere(function (Builder $auto): void {
                    $auto->whereNull('qurban_override')
                        ->where(function (Builder $bySpecies): void {
                            foreach (Species::cases() as $species) {
                                $bySpecies->orWhere(fn (Builder $q) => $q->where('species', $species->value)
                                    ->whereDate('birth_date', '<=', now()->subMonths($species->qurbanMinAgeMonths())->toDateString()));
                            }
                        });
                });
        });
    }
}
