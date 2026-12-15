<?php

namespace App\Repositories\Contracts;

use App\Enums\AnimalStatus;
use App\Models\Animal;
use App\Repositories\Eloquent\EloquentSalesAnimalRepository;
use Illuminate\Container\Attributes\Bind;

/**
 * The animal-side writes of the bookings & sales module: row locks, status changes and the
 * automatic QR release on sale. Must be called inside a DB transaction.
 */
#[Bind(EloquentSalesAnimalRepository::class)]
interface SalesAnimalRepository
{
    /**
     * Re-read the animal with a FOR UPDATE lock (including soft-deleted rows); null when it is gone.
     */
    public function lockForUpdate(int $animalId): ?Animal;

    public function updateStatus(Animal $animal, AnimalStatus $status): void;

    /**
     * Close the open QR tag assignment of the animal (keeps the history row).
     *
     * @return ?string the released tag code, null when the animal had no tag
     */
    public function releaseQrTag(Animal $animal): ?string;

    /**
     * Not soft-deleted animal by slug (any status / visibility), for the public booking request form.
     */
    public function findBySlug(string $slug): ?Animal;
}
