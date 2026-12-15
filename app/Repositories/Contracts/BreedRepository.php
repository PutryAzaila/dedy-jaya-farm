<?php

namespace App\Repositories\Contracts;

use App\Enums\Species;
use App\Models\Breed;
use App\Repositories\Eloquent\EloquentBreedRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Database\Eloquent\Collection;

#[Bind(EloquentBreedRepository::class)]
interface BreedRepository
{
    /**
     * Ordered breeds of the species; a non-empty term keeps names, slugs or aliases containing it (exact name first).
     *
     * @return Collection<int, Breed>
     */
    public function forSpecies(Species $species, string $term = ''): Collection;

    /**
     * Case-insensitive match on name or slug within the species.
     */
    public function findByName(Species $species, string $name): ?Breed;

    /**
     * @param  list<string>  $aliases
     */
    public function create(Species $species, string $name, array $aliases = [], ?int $sortOrder = null): Breed;

    /**
     * @param  list<string>  $aliases
     */
    public function update(Breed $breed, string $name, array $aliases, int $sortOrder): Breed;

    public function delete(Breed $breed): void;

    /**
     * Animals of this breed, trashed ones included (the foreign key blocks deleting either way).
     */
    public function animalCount(Breed $breed): int;

    /**
     * Another breed of the species that already uses the (lower-case) alias as its name or alias.
     */
    public function findUsingAlias(Species $species, string $alias, ?int $exceptId = null): ?Breed;

    /**
     * Another breed of the species with the same name or slug.
     */
    public function findDuplicate(Species $species, string $name, ?int $exceptId = null): ?Breed;
}
