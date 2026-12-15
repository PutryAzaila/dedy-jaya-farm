<?php

namespace App\Repositories\Contracts;

use App\Data\Search\SearchBreed;
use App\Data\Search\SearchCriteria;
use App\Models\Animal;
use App\Repositories\Eloquent\EloquentSearchRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Public animal search queries (only published, available or booked animals are ever returned).
 */
#[Bind(EloquentSearchRepository::class)]
interface SearchRepository
{
    /**
     * Matching animals with breed, cover photo and latest weight loaded, best match first.
     *
     * @return LengthAwarePaginator<int, Animal>
     */
    public function search(SearchCriteria $criteria, int $page, int $perPage): LengthAwarePaginator;

    /**
     * Number of matches per species value for the criteria with the species filter ignored.
     *
     * @return array<string, int>
     */
    public function countBySpecies(SearchCriteria $criteria): array;

    /**
     * @return list<SearchBreed>
     */
    public function breeds(): array;

    /**
     * Names of animals currently listed in the catalog (typo vocabulary).
     *
     * @return list<string>
     */
    public function listedAnimalNames(): array;
}
