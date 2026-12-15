<?php

namespace App\Data\Search;

use App\Enums\AnimalStatus;
use App\Enums\Gender;
use App\Enums\SearchSort;
use App\Enums\Species;

/**
 * Database filters for one search attempt. Built from a ParsedSearchQuery and loosened step by
 * step by AnimalSearchService when nothing matches. Statuses never go beyond available + booked.
 */
final readonly class SearchCriteria
{
    /**
     * @param  list<int>  $breedIds
     * @param  list<AnimalStatus>  $statuses
     * @param  list<string>  $terms
     */
    public function __construct(
        public ?Species $species = null,
        public array $breedIds = [],
        public ?Gender $gender = null,
        public array $statuses = [AnimalStatus::Available, AnimalStatus::Booked],
        public bool $qurbanOnly = false,
        public ?int $priceMin = null,
        public ?int $priceMax = null,
        public ?float $weightMin = null,
        public ?float $weightMax = null,
        public ?int $ageMinMonths = null,
        public ?int $ageMaxMonths = null,
        public ?string $code = null,
        public array $terms = [],
        public ?SearchSort $sort = null,
        public ?string $breedSlug = null,
    ) {}

    public static function fromParsed(ParsedSearchQuery $parsed): self
    {
        return new self(
            species: $parsed->species,
            breedIds: $parsed->breedIds(),
            gender: $parsed->gender,
            statuses: $parsed->status !== null ? [$parsed->status] : [AnimalStatus::Available, AnimalStatus::Booked],
            qurbanOnly: $parsed->wantsQurban,
            priceMin: $parsed->priceMin,
            priceMax: $parsed->priceMax,
            weightMin: $parsed->weightMin,
            weightMax: $parsed->weightMax,
            ageMinMonths: $parsed->ageMinMonths,
            ageMaxMonths: $parsed->ageMaxMonths,
            code: $parsed->code,
            terms: $parsed->terms,
            sort: $parsed->sort,
        );
    }

    /**
     * Copy with some fields replaced, e.g. $criteria->with(['gender' => null]).
     *
     * @param  array<string, mixed>  $changes
     */
    public function with(array $changes): self
    {
        return new self(...array_merge(get_object_vars($this), $changes));
    }

    public function hasPrice(): bool
    {
        return $this->priceMin !== null || $this->priceMax !== null;
    }

    public function hasWeight(): bool
    {
        return $this->weightMin !== null || $this->weightMax !== null;
    }

    public function hasAge(): bool
    {
        return $this->ageMinMonths !== null || $this->ageMaxMonths !== null;
    }
}
