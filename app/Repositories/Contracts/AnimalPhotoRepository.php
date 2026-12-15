<?php

namespace App\Repositories\Contracts;

use App\Models\Animal;
use App\Models\AnimalPhoto;
use App\Repositories\Eloquent\EloquentAnimalPhotoRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Database\Eloquent\Collection;

/**
 * Gallery photos of an animal. Exactly one photo per animal is the cover (enforced here).
 */
#[Bind(EloquentAnimalPhotoRepository::class)]
interface AnimalPhotoRepository
{
    /**
     * @return Collection<int, AnimalPhoto>
     */
    public function forAnimal(Animal $animal): Collection;

    public function countFor(Animal $animal): int;

    /**
     * Lock the animal row (inside a transaction) so gallery changes of one animal run one at a time.
     */
    public function lockAnimal(Animal $animal): void;

    /**
     * Re-read a photo with a row lock (inside a transaction); null when it was deleted meanwhile.
     */
    public function findForUpdate(AnimalPhoto $photo): ?AnimalPhoto;

    public function create(Animal $animal, string $path, bool $isCover): AnimalPhoto;

    /**
     * Store the generated variants; false when the photo no longer exists.
     *
     * @param  array<string, string>  $variants
     */
    public function saveVariants(AnimalPhoto $photo, array $variants): bool;

    /**
     * Flag a photo whose variants could never be built (no-op when it was deleted or already has variants).
     */
    public function markProcessingFailed(AnimalPhoto $photo): void;

    public function setCover(Animal $animal, AnimalPhoto $photo): void;

    /**
     * Make the first photo the cover when the animal has photos but no cover.
     */
    public function ensureCover(Animal $animal): void;

    /**
     * @param  list<int>  $orderedIds  every photo id of the animal, in the wanted order
     */
    public function reorder(Animal $animal, array $orderedIds): void;

    public function delete(AnimalPhoto $photo): void;
}
