<?php

namespace App\Repositories\Eloquent;

use App\Enums\AnimalStatus;
use App\Models\Animal;
use App\Models\QrTagAssignment;
use App\Repositories\Contracts\SalesAnimalRepository;

class EloquentSalesAnimalRepository implements SalesAnimalRepository
{
    public function lockForUpdate(int $animalId): ?Animal
    {
        return Animal::withTrashed()->whereKey($animalId)->lockForUpdate()->first();
    }

    public function updateStatus(Animal $animal, AnimalStatus $status): void
    {
        $animal->status = $status;
        $animal->save();
    }

    public function releaseQrTag(Animal $animal): ?string
    {
        $assignment = QrTagAssignment::query()
            ->with('qrTag')
            ->where('animal_id', $animal->id)
            ->whereNull('released_at')
            ->lockForUpdate()
            ->first();

        if ($assignment === null) {
            return null;
        }

        $assignment->released_at = now();
        $assignment->save();

        return $assignment->qrTag?->code;
    }

    public function findBySlug(string $slug): ?Animal
    {
        return Animal::query()->where('slug', $slug)->first();
    }
}
