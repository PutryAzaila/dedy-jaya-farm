<?php

namespace App\Services\Animals;

use App\Enums\Species;
use App\Exceptions\BusinessRuleException;
use App\Models\Breed;
use App\Repositories\Contracts\BreedRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

/**
 * Breeds: lookup for the animal form combobox (adding an existing breed returns it) and the
 * breeds page (create, edit, delete when unused). Search vocabulary is flushed by the Breed model events.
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

    /**
     * Breeds page: a new breed with aliases; a duplicate name is an error here.
     *
     * @param  list<string>  $aliases
     */
    public function createStrict(Species $species, string $name, array $aliases, ?int $sortOrder): Breed
    {
        $this->ensureNameIsFree($species, $name, null);
        $this->ensureAliasesAreFree($species, $name, $aliases, null);

        try {
            return $this->breeds->create($species, $name, $aliases, $sortOrder);
        } catch (UniqueConstraintViolationException) {
            throw BusinessRuleException::withMessages(['name' => $this->duplicateMessage($species, $name)]);
        }
    }

    /**
     * @param  list<string>  $aliases
     */
    public function update(Breed $breed, string $name, array $aliases, int $sortOrder): Breed
    {
        $this->ensureNameIsFree($breed->species, $name, $breed->id);
        $this->ensureAliasesAreFree($breed->species, $name, $aliases, $breed->id);

        try {
            return $this->breeds->update($breed, $name, $aliases, $sortOrder);
        } catch (UniqueConstraintViolationException) {
            throw BusinessRuleException::withMessages(['name' => $this->duplicateMessage($breed->species, $name)]);
        }
    }

    /**
     * A breed that animals still point to stays: tell how many, so the owner can move them first.
     */
    public function delete(Breed $breed): void
    {
        $inUse = $this->breeds->animalCount($breed);

        if ($inUse > 0) {
            throw BusinessRuleException::withMessages([
                'breed' => "Ras \"{$breed->name}\" masih dipakai {$inUse} ternak, jadi belum bisa dihapus. Ganti ras ternaknya dulu.",
            ]);
        }

        $this->breeds->delete($breed);
    }

    private function ensureNameIsFree(Species $species, string $name, ?int $exceptId): void
    {
        if ($this->breeds->findDuplicate($species, $name, $exceptId) !== null) {
            throw BusinessRuleException::withMessages(['name' => $this->duplicateMessage($species, $name, $exceptId)]);
        }
    }

    private function duplicateMessage(Species $species, string $name, ?int $exceptId = null): string
    {
        $existing = $this->breeds->findDuplicate($species, $name, $exceptId);

        return 'Ras "'.($existing?->name ?? $name).'" sudah ada di daftar '.mb_strtolower($species->label()).'.';
    }

    /**
     * An alias must point to one breed only, otherwise a search for it would be ambiguous.
     *
     * @param  list<string>  $aliases
     */
    private function ensureAliasesAreFree(Species $species, string $name, array $aliases, ?int $exceptId): void
    {
        foreach ($aliases as $alias) {
            if (Str::lower($alias) === Str::lower($name)) {
                continue;
            }

            $owner = $this->breeds->findUsingAlias($species, $alias, $exceptId);

            if ($owner !== null) {
                throw BusinessRuleException::withMessages(['aliases' => "Nama lain \"{$alias}\" sudah dipakai ras {$owner->name}."]);
            }
        }
    }
}
