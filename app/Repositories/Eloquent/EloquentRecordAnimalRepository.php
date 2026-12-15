<?php

namespace App\Repositories\Eloquent;

use App\Enums\AnimalStatus;
use App\Enums\Species;
use App\Models\Animal;
use App\Models\WeightRecord;
use App\Repositories\Contracts\RecordAnimalRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentRecordAnimalRepository implements RecordAnimalRepository
{
    /**
     * @var list<string>
     */
    private const array PICKER_RELATIONS = ['breed:id,name', 'coverPhoto', 'qrTag', 'latestWeightRecord'];

    public function paginateForPicker(?string $search, ?Species $species, int $perPage): LengthAwarePaginator
    {
        return Animal::query()
            ->select('animals.*')
            ->addSelect(['last_weighed_on' => WeightRecord::query()
                ->select('weighed_at')
                ->whereColumn('weight_records.animal_id', 'animals.id')
                ->orderByDesc('weighed_at')
                ->limit(1)])
            ->withStatus(AnimalStatus::Available, AnimalStatus::Booked)
            ->when($species, fn (Builder $query) => $query->ofSpecies($species))
            ->when($search, function (Builder $query, string $term): void {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn (Builder $match) => $match
                    ->where('tag_number', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhereHas('qrTag', fn (Builder $tag) => $tag->where('qr_tags.code', mb_strtoupper($term))));
            })
            ->with(self::PICKER_RELATIONS)
            ->orderByRaw('last_weighed_on is null desc')
            ->orderBy('last_weighed_on')
            ->orderBy('tag_number')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function loadForPicker(Animal $animal): Animal
    {
        return $animal->loadMissing(self::PICKER_RELATIONS);
    }

    public function lockForUpdate(Animal $animal): Animal
    {
        return Animal::query()->whereKey($animal->getKey())->lockForUpdate()->firstOrFail();
    }
}
