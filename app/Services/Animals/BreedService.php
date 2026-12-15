<?php

namespace App\Services\Animals;

use App\Enums\Species;
use App\Models\Breed;
use App\Repositories\Contracts\BreedRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Breed lookup for the animal form combobox; adding a breed that already exists returns it.
 */
class BreedService
{
    public function __construct(private readonly BreedRepository $breeds) {}

    /**
     * Breeds of the species, optionally narrowed to names/aliases containing the typed term.
     *
     * @return Collection<int, Breed>
     */
    public function forSpecies(Species $species, string $term = ''): Collection
    {
        return $this->breeds->forSpecies($species, $term);
    }

    /**
     * @return array{Breed, bool} the breed and whether it was newly created
     */
    public function findOrCreate(Species $species, string $name): array
    {
        $existing = $this->breeds->findByName($species, $name);

        if ($existing !== null) {
            return [$existing, false];
        }

        try {
            return [$this->breeds->create($species, $name), true];
        } catch (UniqueConstraintViolationException $exception) {
            // Added by someone else at the same moment: use theirs.
            $existing = $this->breeds->findByName($species, $name);

            return $existing !== null ? [$existing, false] : throw $exception;
        }
    }
}
