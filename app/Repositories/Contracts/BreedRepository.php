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
     * @return Collection<int, Breed>
     */
    public function forSpecies(Species $species): Collection;

    /**
     * Case-insensitive match on name or slug within the species.
     */
    public function findByName(Species $species, string $name): ?Breed;

    public function create(Species $species, string $name): Breed;
}
