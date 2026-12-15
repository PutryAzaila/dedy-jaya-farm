<?php

namespace App\Repositories\Eloquent;

use App\Data\Animals\AdminAnimalFilters;
use App\Enums\AnimalStatus;
use App\Enums\ArchiveReason;
use App\Enums\Species;
use App\Models\Animal;
use App\Models\AnimalArchive;
use App\Models\Booking;
use App\Models\Cow;
use App\Models\Goat;
use App\Models\QrTag;
use App\Models\QrTagAssignment;
use App\Models\User;
use App\Models\WeightRecord;
use App\Repositories\Contracts\AdminAnimalRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class EloquentAdminAnimalRepository implements AdminAnimalRepository
{
    /**
     * Relations shown on every list card / table row.
     *
     * @var list<string>
     */
    private const array LIST_RELATIONS = ['breed', 'cow', 'goat', 'latestWeightRecord', 'coverPhoto', 'qrTag'];

    /**
     * @return LengthAwarePaginator<int, Animal>
     */
    public function paginate(AdminAnimalFilters $filters): LengthAwarePaginator
    {
        $query = $this->filtered($filters);
        $statuses = $filters->statuses();

        if ($statuses !== null) {
            $query->withStatus(...$statuses);
        }

        $query->with(self::LIST_RELATIONS);
        $this->applySort($query, $filters);

        return $query->paginate($filters->perPage)
            ->withQueryString();
    }

    /**
     * A clicked column header (`sort_by`) wins over the preset order; unknown values never reach here
     * (the request whitelists them) and fall back to the preset anyway.
     *
     * @param  Builder<Animal>  $query
     */
    private function applySort(Builder $query, AdminAnimalFilters $filters): void
    {
        if ($filters->sortBy !== null && $this->applyColumnSort($query, $filters->sortBy, $filters->sortDirection)) {
            return;
        }

        $lastWeighed = '(select max(weighed_at) from weight_records where weight_records.animal_id = animals.id and weight_records.deleted_at is null)';

        match ($filters->sort) {
            AdminAnimalFilters::SORT_LONGEST_NOT_WEIGHED => $query
                ->orderByRaw("{$lastWeighed} is not null")
                ->orderByRaw("{$lastWeighed} asc")
                ->orderBy('tag_number'),
            AdminAnimalFilters::SORT_TAG_NUMBER => $query->orderBy('tag_number'),
            default => $query->catalogOrder(),
        };
    }

    /**
     * Orders by one table column; rows without a value (no weight, no birth date, no price) always come last.
     * Age sorts on the birth date, so ascending age means the youngest first.
     *
     * @param  Builder<Animal>  $query
     */
    private function applyColumnSort(Builder $query, string $column, string $direction): bool
    {
        $direction = $direction === 'desc' ? 'desc' : 'asc';

        $expression = match ($column) {
            'tag_number' => 'animals.tag_number',
            'name' => 'animals.name',
            'breed' => '(select breeds.name from breeds where breeds.id = animals.breed_id)',
            'weight' => '(select weight_records.weight_kg from weight_records where weight_records.animal_id = animals.id and weight_records.deleted_at is null order by weight_records.weighed_at desc, weight_records.id desc limit 1)',
            'age' => 'animals.birth_date',
            'price' => 'animals.price_min',
            'arrived_at' => 'animals.arrived_at',
            'status' => 'animals.status',
            default => null,
        };

        if ($expression === null) {
            return false;
        }

        $effectiveDirection = $column === 'age' ? ($direction === 'asc' ? 'desc' : 'asc') : $direction;

        $query->orderByRaw("({$expression}) is null")
            ->orderByRaw("({$expression}) {$effectiveDirection}")
            ->orderBy('animals.id');

        return true;
    }

    /**
     * @return array{active: int, available: int, booked: int, sold: int, archived: int, all: int}
     */
    public function statusCounts(AdminAnimalFilters $filters): array
    {
        /** @var array<string, int> $rows */
        $rows = $this->filtered($filters)
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();

        $count = fn (AnimalStatus $status): int => $rows[$status->value] ?? 0;

        return [
            'active' => $count(AnimalStatus::Available) + $count(AnimalStatus::Booked),
            'available' => $count(AnimalStatus::Available),
            'booked' => $count(AnimalStatus::Booked),
            'sold' => $count(AnimalStatus::Sold),
            'archived' => $count(AnimalStatus::Archived),
            'all' => array_sum($rows),
        ];
    }

    /**
     * @return LengthAwarePaginator<int, Animal>
     */
    public function paginateTrashed(int $perPage): LengthAwarePaginator
    {
        return Animal::query()
            ->onlyTrashed()
            ->with(self::LIST_RELATIONS)
            ->latest('deleted_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function loadDetail(Animal $animal): Animal
    {
        return $animal->load([
            ...self::LIST_RELATIONS,
            'photos',
            'activeBooking.buyer',
            'currentArchive',
        ]);
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Animal>
     */
    public function findManyForBulk(array $ids, bool $onlyTrashed = false): Collection
    {
        return Animal::query()
            ->when($onlyTrashed, fn (Builder $query) => $query->onlyTrashed())
            ->whereKey($ids)
            ->get()
            ->keyBy('id');
    }

    public function lockForUpdate(Animal $animal, bool $withTrashed = false): Animal
    {
        return Animal::query()
            ->when($withTrashed, fn (Builder $query) => $query->withTrashed())
            ->lockForUpdate()
            ->findOrFail($animal->getKey());
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $details
     */
    public function create(array $attributes, array $details): Animal
    {
        $animal = Animal::query()->create($attributes);

        $this->subtypeModel($animal->species)::query()->create(['animal_id' => $animal->id, ...$details]);

        return $animal;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>|null  $details
     */
    public function update(Animal $animal, array $attributes, ?array $details): Animal
    {
        $animal->update($attributes);

        if ($details !== null) {
            $this->subtypeModel($animal->species)::query()->updateOrCreate(['animal_id' => $animal->id], $details);
            $animal->unsetRelation($animal->species === Species::Cow ? 'cow' : 'goat');
        }

        return $animal;
    }

    public function setStatus(Animal $animal, AnimalStatus $status): void
    {
        $animal->update(['status' => $status]);
    }

    public function softDelete(Animal $animal): void
    {
        $animal->delete();
    }

    public function restore(Animal $animal): void
    {
        $animal->restore();
    }

    public function recordInitialWeight(Animal $animal, float $weightKg, ?User $user): void
    {
        WeightRecord::query()->create([
            'animal_id' => $animal->id,
            'weighed_at' => $animal->arrived_at->toDateString(),
            'weight_kg' => $weightKg,
            'note' => 'Berat awal saat registrasi.',
            'created_by' => $user?->id,
        ]);
    }

    public function releaseQrTag(Animal $animal): void
    {
        QrTagAssignment::query()
            ->where('animal_id', $animal->id)
            ->whereNull('released_at')
            ->update(['released_at' => now()]);

        $animal->unsetRelation('qrTag');
    }

    public function reattachQrTagReleasedByTrash(Animal $animal, Carbon $deletedAt): ?string
    {
        if ($animal->status !== AnimalStatus::Available) {
            return null;
        }

        $released = QrTagAssignment::query()
            ->where('animal_id', $animal->id)
            ->whereNotNull('released_at')
            ->where('released_at', '>=', $deletedAt->copy()->subMinute())
            ->latest('released_at')
            ->latest('id')
            ->first();

        if ($released === null) {
            return null;
        }

        $tag = QrTag::query()->lockForUpdate()->find($released->qr_tag_id);

        if ($tag === null
            || QrTagAssignment::query()->where('qr_tag_id', $tag->id)->whereNull('released_at')->exists()
            || QrTagAssignment::query()->where('animal_id', $animal->id)->whereNull('released_at')->exists()) {
            return null;
        }

        QrTagAssignment::query()->create([
            'qr_tag_id' => $tag->id,
            'animal_id' => $animal->id,
            'assigned_at' => now(),
            'assigned_by' => $released->assigned_by,
        ]);

        return $tag->code;
    }

    public function cancelActiveBooking(Animal $animal, string $reason): bool
    {
        $cancelled = Booking::query()
            ->where('animal_id', $animal->id)
            ->active()
            ->update(['cancelled_at' => now(), 'cancel_reason' => $reason]);

        $animal->unsetRelation('activeBooking');

        return $cancelled > 0;
    }

    public function openArchive(Animal $animal, ArchiveReason $reason, ?string $note, AnimalStatus $previousStatus, ?User $user): AnimalArchive
    {
        $archive = AnimalArchive::query()->create([
            'animal_id' => $animal->id,
            'reason' => $reason,
            'note' => $note,
            'previous_status' => $previousStatus,
            'archived_at' => now(),
            'archived_by' => $user?->id,
        ]);

        $animal->unsetRelation('currentArchive');

        return $archive;
    }

    public function closeOpenArchive(Animal $animal, ?User $user): void
    {
        AnimalArchive::query()
            ->where('animal_id', $animal->id)
            ->whereNull('restored_at')
            ->update(['restored_at' => now(), 'restored_by' => $user?->id]);

        $animal->unsetRelation('currentArchive');
    }

    /**
     * Species + search + breed filters shared by the list and the status counts.
     *
     * @return Builder<Animal>
     */
    private function filtered(AdminAnimalFilters $filters): Builder
    {
        return Animal::query()
            ->when($filters->species, fn (Builder $query, Species $species) => $query->ofSpecies($species))
            ->when($filters->breedId, fn (Builder $query, int $breedId) => $query->where('breed_id', $breedId))
            ->when($filters->search, function (Builder $query, string $search): void {
                $term = '%'.addcslashes($search, '\\%_').'%';

                $query->where(fn (Builder $group) => $group
                    ->whereLike('tag_number', $term)
                    ->orWhereLike('name', $term)
                    ->orWhereHas('breed', fn (Builder $breed) => $breed->whereLike('name', $term)));
            });
    }

    /**
     * @return class-string<Cow|Goat>
     */
    private function subtypeModel(Species $species): string
    {
        return match ($species) {
            Species::Cow => Cow::class,
            Species::Goat => Goat::class,
        };
    }
}
