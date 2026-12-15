<?php

namespace App\Repositories\Contracts;

use App\Enums\HealthTaskGroup;
use App\Enums\Species;
use App\Models\Animal;
use App\Models\HealthRecord;
use App\Repositories\Eloquent\EloquentHealthRecordRepository;
use Carbon\CarbonInterface;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Health history + scheduled tasks persistence (records module). Trashed rows are excluded unless stated.
 */
#[Bind(EloquentHealthRecordRepository::class)]
interface HealthRecordRepository
{
    /**
     * All records of the animal (unsorted), with their creator.
     *
     * @return Collection<int, HealthRecord>
     */
    public function forAnimal(Animal $animal): Collection;

    /**
     * Record by id whose animal is not in the trash.
     */
    public function findForAliveAnimal(int $id, bool $trashed = false): ?HealthRecord;

    /**
     * Records by id for a bulk action, keyed by id, with their animal (records of trashed animals excluded).
     *
     * @param  list<int>  $ids
     * @return Collection<int, HealthRecord>
     */
    public function findManyForAliveAnimals(array $ids): Collection;

    /**
     * Re-read the record with a row lock (call inside a transaction).
     */
    public function lockForUpdate(HealthRecord $record): HealthRecord;

    /**
     * Tasks of one overview group for active (available/booked, not trashed) animals.
     *
     * @return LengthAwarePaginator<int, HealthRecord>
     */
    public function paginateGroup(HealthTaskGroup $group, CarbonInterface $today, ?Species $species, ?string $search, int $perPage): LengthAwarePaginator;

    /**
     * Number of tasks per overview group (same filters as paginateGroup).
     *
     * @return array<string, int>
     */
    public function countGroups(CarbonInterface $today, ?Species $species, ?string $search): array;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): HealthRecord;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(HealthRecord $record, array $attributes): HealthRecord;

    public function delete(HealthRecord $record): void;

    public function restore(HealthRecord $record): void;
}
