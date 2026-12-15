<?php

namespace App\Repositories\Contracts;

use App\Models\Animal;
use App\Models\WeightRecord;
use App\Repositories\Eloquent\EloquentWeightRecordRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Support\Collection;

/**
 * Weighing history persistence (records module). Trashed rows are excluded unless stated.
 */
#[Bind(EloquentWeightRecordRepository::class)]
interface WeightRecordRepository
{
    /**
     * Records of the animal, newest weighing first, with their creator.
     *
     * @return Collection<int, WeightRecord>
     */
    public function forAnimal(Animal $animal): Collection;

    /**
     * Record by id whose animal is not in the trash.
     */
    public function findForAliveAnimal(int $id, bool $trashed = false): ?WeightRecord;

    public function existsOnDate(int $animalId, string $date, ?int $exceptId = null): bool;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): WeightRecord;

    /**
     * Re-read the record with a row lock (call inside a transaction); trashed rows are not found.
     */
    public function lockForUpdate(WeightRecord $record): WeightRecord;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(WeightRecord $record, array $attributes): WeightRecord;

    public function delete(WeightRecord $record): void;

    public function restore(WeightRecord $record): void;
}
