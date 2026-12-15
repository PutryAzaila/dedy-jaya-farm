<?php

namespace App\Repositories\Eloquent;

use App\Enums\Species;
use App\Models\Breed;
use App\Repositories\Contracts\BreedRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class EloquentBreedRepository implements BreedRepository
{
    /**
     * @return Collection<int, Breed>
     */
    public function forSpecies(Species $species): Collection
    {
        return Breed::query()->ofSpecies($species)->ordered()->get();
    }

    public function findByName(Species $species, string $name): ?Breed
    {
        return Breed::query()
            ->ofSpecies($species)
            ->where(fn (Builder $query) => $query
                ->whereRaw('lower(name) = ?', [Str::lower($name)])
                ->when(Str::slug($name) !== '', fn (Builder $bySlug) => $bySlug->orWhere('slug', Str::slug($name))))
            ->first();
    }

    public function create(Species $species, string $name): Breed
    {
        return Breed::query()->create([
            'species' => $species,
            'name' => $name,
            'slug' => Str::slug($name),
            'aliases' => [],
            'sort_order' => ((int) Breed::query()->ofSpecies($species)->max('sort_order')) + 1,
        ]);
    }
}
