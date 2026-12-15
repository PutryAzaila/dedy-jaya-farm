<?php

namespace App\Services\Search;

use App\Data\Search\SearchBreed;
use App\Enums\AnimalStatus;
use App\Enums\Gender;
use App\Enums\SearchSort;
use App\Enums\Species;

/**
 * Mutable scratchpad used by SearchQueryParser while walking the tokens of one query.
 *
 * @internal
 */
final class ParserState
{
    /** @var list<array{text: string, role: string}> */
    public array $tokens = [];

    /** @var array<string, Species> */
    public array $species = [];

    /** @var array<string, Gender> */
    public array $genders = [];

    /** @var array<int, SearchBreed> */
    public array $breeds = [];

    public ?AnimalStatus $status = null;

    public bool $qurban = false;

    public bool $sheep = false;

    public ?SearchSort $sort = null;

    public ?string $ageWord = null;

    public ?int $priceMin = null;

    public ?int $priceMax = null;

    public bool $priceIsApproximate = false;

    public ?float $weightMin = null;

    public ?float $weightMax = null;

    public ?int $ageMinMonths = null;

    public ?int $ageMaxMonths = null;

    public ?string $code = null;

    public ?string $codeLabel = null;

    /**
     * @param  list<string>  $tokens
     */
    public function mark(int $index, int $length, array $tokens, string $role): void
    {
        for ($offset = 0; $offset < $length; $offset++) {
            $this->tokens[] = ['text' => $tokens[$index + $offset], 'role' => $role];
        }
    }

    public function addSpecies(Species $species): string
    {
        $this->species[$species->value] = $species;

        return 'species';
    }

    public function addSheep(): string
    {
        $this->sheep = true;

        return $this->addSpecies(Species::Goat);
    }

    public function addGender(Gender $gender): string
    {
        $this->genders[$gender->value] = $gender;

        return 'gender';
    }

    public function addStatus(AnimalStatus $status): string
    {
        $this->status ??= $status;

        return 'status';
    }

    public function addQurban(): string
    {
        $this->qurban = true;

        return 'qurban';
    }

    public function addSort(SearchSort $sort): string
    {
        $this->sort ??= $sort;

        return 'sort';
    }

    public function addAgeWord(string $kind, ?Species $species): string
    {
        $this->ageWord ??= $kind;

        if ($species !== null) {
            $this->species[$species->value] = $species;
        }

        return 'age';
    }

    public function addBreed(SearchBreed $breed): string
    {
        $this->breeds[$breed->id] = $breed;

        return 'breed';
    }
}
