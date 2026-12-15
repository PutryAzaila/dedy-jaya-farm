<?php

namespace App\Repositories\Eloquent;

use App\Models\Animal;
use App\Models\WeightRecord;
use App\Repositories\Contracts\WeightRecordRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentWeightRecordRepository implements WeightRecordRepository
{
    public function forAnimal(Animal $animal): Collection
    {
        return $animal->weightRecords()
            ->with('creator:id,name')
            ->orderByDesc('weighed_at')
            ->orderByDesc('id')
            ->get();
    }

    public function findForAliveAnimal(int $id, bool $trashed = false): ?WeightRecord
    {
        return WeightRecord::query()
            ->when($trashed, fn (Builder $query) => $query->onlyTrashed())
            ->whereKey($id)
            ->whereHas('animal', fn (Builder $query) => $query->whereNull('deleted_at'))
            ->first();
    }

    public function existsOnDate(int $animalId, string $date, ?int $exceptId = null): bool
    {
        return WeightRecord::query()
            ->where('animal_id', $animalId)
            ->whereDate('weighed_at', $date)
            ->when($exceptId !== null, fn (Builder $query) => $query->whereKeyNot($exceptId))
            ->exists();
    }

    public function create(array $attributes): WeightRecord
    {
        return WeightRecord::query()->create($attributes);
    }

    public function lockForUpdate(WeightRecord $record): WeightRecord
    {
        return WeightRecord::query()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();
    }

    public function update(WeightRecord $record, array $attributes): WeightRecord
    {
        $record->update($attributes);

        return $record;
    }

    public function delete(WeightRecord $record): void
    {
        $record->delete();
    }

    public function restore(WeightRecord $record): void
    {
        $record->restore();
    }
}
