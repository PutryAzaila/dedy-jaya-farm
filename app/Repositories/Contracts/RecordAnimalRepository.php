<?php

namespace App\Repositories\Contracts;

use App\Enums\Species;
use App\Models\Animal;
use App\Repositories\Eloquent\EloquentRecordAnimalRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Animal lookups used by the record flows (picker for weighing / health records).
 */
#[Bind(EloquentRecordAnimalRepository::class)]
interface RecordAnimalRepository
{
    /**
     * Active animals (available + booked) matching tag / name / QR code; never weighed
     * or longest-unweighed first.
     *
     * @return LengthAwarePaginator<int, Animal>
     */
    public function paginateForPicker(?string $search, ?Species $species, int $perPage): LengthAwarePaginator;

    /**
     * Load what the picker card needs on a single animal.
     */
    public function loadForPicker(Animal $animal): Animal;

    /**
     * Re-read the animal with a row lock (call inside a transaction).
     */
    public function lockForUpdate(Animal $animal): Animal;
}
