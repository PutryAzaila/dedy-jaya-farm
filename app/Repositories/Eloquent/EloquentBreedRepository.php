<?php

namespace App\Repositories\Eloquent;

use App\Enums\Species;
use App\Models\Animal;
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
    public function forSpecies(Species $species, string $term = ''): Collection
    {
        $term = Str::lower(trim($term));

        if ($term === '') {
            return Breed::query()->ofSpecies($species)->withAnimalCount()->ordered()->get();
        }

        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
        $like = "%{$escaped}%";

        return Breed::query()
            ->ofSpecies($species)
            ->withAnimalCount()
            ->where(fn (Builder $query) => $query
                ->whereRaw("lower(name) like ? escape '!'", [$like])
                ->orWhereRaw("lower(slug) like ? escape '!'", [$like])
                ->orWhereRaw("lower(cast(aliases as char)) like ? escape '!'", [$like]))
            ->orderByRaw("case when lower(name) = ? then 0 when lower(name) like ? escape '!' then 1 else 2 end", [$term, "{$escaped}%"])
            ->ordered()
            ->get();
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

    /**
     * @param  list<string>  $aliases
     */
    public function create(Species $species, string $name, array $aliases = [], ?int $sortOrder = null): Breed
    {
        return Breed::query()->create([
            'species' => $species,
            'name' => $name,
            'slug' => Str::slug($name),
            'aliases' => $aliases,
            'sort_order' => $sortOrder ?? ((int) Breed::query()->ofSpecies($species)->max('sort_order')) + 1,
        ]);
    }

    /**
     * @param  list<string>  $aliases
     */
    public function update(Breed $breed, string $name, array $aliases, int $sortOrder): Breed
    {
        $breed->update([
            'name' => $name,
            'slug' => Str::slug($name),
            'aliases' => $aliases,
            'sort_order' => $sortOrder,
        ]);

        return $breed;
    }

    public function delete(Breed $breed): void
    {
        $breed->delete();
    }

    public function animalCount(Breed $breed): int
    {
        return Animal::withTrashed()->where('breed_id', $breed->id)->count();
    }

    public function findUsingAlias(Species $species, string $alias, ?int $exceptId = null): ?Breed
    {
        return Breed::query()
            ->ofSpecies($species)
            ->when($exceptId, fn (Builder $query, int $id) => $query->whereKeyNot($id))
            ->get()
            ->first(fn (Breed $breed): bool => Str::lower($breed->name) === $alias
                || in_array($alias, array_map(Str::lower(...), $breed->aliases ?? []), true));
    }

    public function findDuplicate(Species $species, string $name, ?int $exceptId = null): ?Breed
    {
        return Breed::query()
            ->ofSpecies($species)
            ->when($exceptId, fn (Builder $query, int $id) => $query->whereKeyNot($id))
            ->where(fn (Builder $query) => $query
                ->whereRaw('lower(name) = ?', [Str::lower($name)])
                ->when(Str::slug($name) !== '', fn (Builder $bySlug) => $bySlug->orWhere('slug', Str::slug($name))))
            ->first();
    }
}
