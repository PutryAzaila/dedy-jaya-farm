<?php

namespace App\Repositories\Eloquent;

use App\Models\Animal;
use App\Models\AnimalPhoto;
use App\Repositories\Contracts\AnimalPhotoRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class EloquentAnimalPhotoRepository implements AnimalPhotoRepository
{
    /**
     * @return Collection<int, AnimalPhoto>
     */
    public function forAnimal(Animal $animal): Collection
    {
        return $animal->photos()->get();
    }

    public function countFor(Animal $animal): int
    {
        return $animal->photos()->count();
    }

    public function lockAnimal(Animal $animal): void
    {
        Animal::query()->whereKey($animal->getKey())->lockForUpdate()->first();
    }

    public function findForUpdate(AnimalPhoto $photo): ?AnimalPhoto
    {
        return AnimalPhoto::query()->whereKey($photo->getKey())->lockForUpdate()->first();
    }

    public function create(Animal $animal, string $path, bool $isCover): AnimalPhoto
    {
        $nextSortOrder = ((int) $animal->photos()->max('sort_order')) + ($animal->photos()->exists() ? 1 : 0);

        return $animal->photos()->create([
            'path' => $path,
            'variants' => null,
            'sort_order' => $nextSortOrder,
            'is_cover' => $isCover,
        ]);
    }

    /**
     * @param  array<string, string>  $variants
     */
    public function saveVariants(AnimalPhoto $photo, array $variants): bool
    {
        return DB::transaction(function () use ($photo, $variants): bool {
            $current = $this->findForUpdate($photo);

            if ($current === null) {
                return false;
            }

            $current->forceFill(['variants' => $variants, 'processing_failed_at' => null])->save();
            $photo->setRawAttributes($current->getAttributes(), true);

            return true;
        });
    }

    public function markProcessingFailed(AnimalPhoto $photo): void
    {
        AnimalPhoto::query()->whereKey($photo->getKey())->whereNull('variants')->update(['processing_failed_at' => now()]);
    }

    public function setCover(Animal $animal, AnimalPhoto $photo): void
    {
        AnimalPhoto::query()->where('animal_id', $animal->id)->whereKeyNot($photo->id)->update(['is_cover' => false]);
        $photo->forceFill(['is_cover' => true])->save();
    }

    public function ensureCover(Animal $animal): void
    {
        if ($animal->photos()->where('is_cover', true)->exists()) {
            return;
        }

        $first = $animal->photos()->first();

        if ($first !== null) {
            $first->forceFill(['is_cover' => true])->save();
        }
    }

    /**
     * @param  list<int>  $orderedIds
     */
    public function reorder(Animal $animal, array $orderedIds): void
    {
        foreach (array_values($orderedIds) as $position => $id) {
            AnimalPhoto::query()->where('animal_id', $animal->id)->whereKey($id)->update(['sort_order' => $position]);
        }
    }

    public function delete(AnimalPhoto $photo): void
    {
        $photo->delete();
    }
}
