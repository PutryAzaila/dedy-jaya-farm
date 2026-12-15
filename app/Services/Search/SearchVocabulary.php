<?php

namespace App\Services\Search;

use App\Data\Search\SearchBreed;
use App\Enums\Species;
use App\Repositories\Contracts\SearchRepository;
use Illuminate\Support\Facades\Cache;

/**
 * Builds the SearchDictionary from config/search.php plus the breeds table and listed animal
 * names. The database part is cached for a day and forgotten by SearchServiceProvider whenever
 * an animal or breed changes.
 */
class SearchVocabulary
{
    public const string CACHE_KEY = 'search:vocabulary:v1';

    public function __construct(private readonly SearchRepository $repository) {}

    /**
     * Built fresh on every call (cheap) so long-lived processes never keep a stale copy.
     */
    public function dictionary(): SearchDictionary
    {
        /** @var array{breeds: list<array{id: int, name: string, species: string, aliases: list<string>}>, names: list<string>} $data */
        $data = Cache::remember(self::CACHE_KEY, now()->addDay(), fn (): array => [
            'breeds' => array_map(fn (SearchBreed $breed): array => [
                'id' => $breed->id,
                'name' => $breed->name,
                'species' => $breed->species->value,
                'aliases' => $breed->aliases,
            ], $this->repository->breeds()),
            'names' => $this->repository->listedAnimalNames(),
        ]);

        $breeds = array_map(fn (array $breed): SearchBreed => new SearchBreed(
            id: $breed['id'],
            name: $breed['name'],
            species: Species::from($breed['species']),
            aliases: $breed['aliases'],
        ), $data['breeds']);

        return new SearchDictionary((array) config('search', []), $breeds, $data['names']);
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
