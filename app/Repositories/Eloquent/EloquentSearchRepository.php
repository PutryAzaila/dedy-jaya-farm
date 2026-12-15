<?php

namespace App\Repositories\Eloquent;

use App\Data\Search\SearchBreed;
use App\Data\Search\SearchCriteria;
use App\Enums\AnimalStatus;
use App\Enums\SearchSort;
use App\Enums\Species;
use App\Models\Animal;
use App\Models\Breed;
use App\Models\WeightRecord;
use App\Repositories\Contracts\SearchRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Search over the public catalog. Portable SQL (MySQL + SQLite): free-text words use LIKE with
 * an explicit escape character, which also matches inside words ("osin" → Limousin) on the
 * small catalog of one farm.
 */
class EloquentSearchRepository implements SearchRepository
{
    private const string NORMALIZED_TAG = "replace(lower(animals.tag_number), '-', '')";

    /**
     * @return LengthAwarePaginator<int, Animal>
     */
    public function search(SearchCriteria $criteria, int $page, int $perPage): LengthAwarePaginator
    {
        $query = $this->filtered($criteria)
            ->select('animals.*')
            ->with(['breed', 'coverPhoto', 'latestWeightRecord']);

        $this->orderByRelevance($query, $criteria);

        return $query->paginate($perPage, ['animals.*'], 'page', $page);
    }

    /**
     * @return array<string, int>
     */
    public function countBySpecies(SearchCriteria $criteria): array
    {
        return $this->filtered($criteria->with(['species' => null]))
            ->toBase()
            ->select('species')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('species')
            ->pluck('aggregate', 'species')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();
    }

    /**
     * @return list<SearchBreed>
     */
    public function breeds(): array
    {
        return Breed::query()
            ->ordered()
            ->get()
            ->map(fn (Breed $breed): SearchBreed => new SearchBreed(
                id: $breed->id,
                name: $breed->name,
                species: $breed->species,
                aliases: array_values(array_map(strval(...), $breed->aliases ?? [])),
            ))
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    public function listedAnimalNames(): array
    {
        return Animal::query()
            ->listedInCatalog()
            ->whereNotNull('name')
            ->distinct()
            ->pluck('name')
            ->map(fn (mixed $name): string => (string) $name)
            ->values()
            ->all();
    }

    /**
     * @return Builder<Animal>
     */
    private function filtered(SearchCriteria $criteria): Builder
    {
        $query = Animal::query()
            ->listedInCatalog()
            ->withStatus(...$criteria->statuses);

        if ($criteria->species !== null) {
            $query->ofSpecies($criteria->species);
        }

        if ($criteria->breedIds !== []) {
            $query->whereIn('animals.breed_id', $criteria->breedIds);
        }

        if ($criteria->breedSlug !== null) {
            $query->whereHas('breed', fn (Builder $query): Builder => $query->where('breeds.slug', $criteria->breedSlug));
        }

        if ($criteria->gender !== null) {
            $query->where('animals.gender', $criteria->gender->value);
        }

        if ($criteria->qurbanOnly) {
            $this->whereQurbanEligible($query);
        }

        if ($criteria->hasPrice()) {
            $this->wherePriceOverlaps($query, $criteria->priceMin, $criteria->priceMax);
        }

        if ($criteria->hasWeight()) {
            $this->whereLatestWeightBetween($query, $criteria->weightMin, $criteria->weightMax);
        }

        if ($criteria->hasAge()) {
            $this->whereAgeBetween($query, $criteria->ageMinMonths, $criteria->ageMaxMonths);
        }

        if ($criteria->code !== null) {
            $this->whereCode($query, $criteria->code);
        }

        foreach ($criteria->terms as $term) {
            $this->whereTerm($query, $term);
        }

        return $query;
    }

    /**
     * Manual override wins; otherwise old enough for the species (cow ≥ 24 months, goat ≥ 12).
     *
     * @param  Builder<Animal>  $query
     */
    private function whereQurbanEligible(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query->where('animals.qurban_override', true)
                ->orWhere(function (Builder $query): void {
                    $query->whereNull('animals.qurban_override')
                        ->where(function (Builder $query): void {
                            foreach (Species::cases() as $species) {
                                $query->orWhere(function (Builder $query) use ($species): void {
                                    $query->where('animals.species', $species->value)
                                        ->whereDate('animals.birth_date', '<=', now()->subMonthsNoOverflow($species->qurbanMinAgeMonths())->toDateString());
                                });
                            }
                        });
                });
        });
    }

    /**
     * The animal's own price range must overlap the searched range; unpriced animals never match.
     *
     * @param  Builder<Animal>  $query
     */
    private function wherePriceOverlaps(Builder $query, ?int $min, ?int $max): void
    {
        $query->whereRaw('coalesce(animals.price_min, animals.price_max) is not null');

        if ($max !== null) {
            $query->whereRaw('coalesce(animals.price_min, animals.price_max) <= ?', [$max]);
        }

        if ($min !== null) {
            $query->whereRaw('coalesce(animals.price_max, animals.price_min) >= ?', [$min]);
        }
    }

    /**
     * @param  Builder<Animal>  $query
     */
    private function whereLatestWeightBetween(Builder $query, ?float $min, ?float $max): void
    {
        if ($min !== null) {
            $query->where($this->latestWeightSubquery(), '>=', $min);
        }

        if ($max !== null) {
            $query->where($this->latestWeightSubquery(), '<=', $max);
        }
    }

    /**
     * Age in whole months is derived from birth_date; animals without a birth date never match.
     *
     * @param  Builder<Animal>  $query
     */
    private function whereAgeBetween(Builder $query, ?int $minMonths, ?int $maxMonths): void
    {
        $query->whereNotNull('animals.birth_date');

        if ($minMonths !== null) {
            $query->whereDate('animals.birth_date', '<=', now()->subMonthsNoOverflow($minMonths)->toDateString());
        }

        if ($maxMonths !== null) {
            $query->whereDate('animals.birth_date', '>', now()->subMonthsNoOverflow($maxMonths + 1)->toDateString());
        }
    }

    /**
     * Ear tag ("djf1001" matches "DJF-1001"; digits only match the end of the tag) or the QR tag it wears.
     *
     * @param  Builder<Animal>  $query
     */
    private function whereCode(Builder $query, string $code): void
    {
        $isDigits = ctype_digit($code);
        $qrCodes = $isDigits ? [$code, 'q'.str_pad($code, 3, '0', STR_PAD_LEFT)] : [$code];

        $query->where(function (Builder $query) use ($code, $isDigits, $qrCodes): void {
            $query->whereRaw(self::NORMALIZED_TAG.' = ?', [$code]);

            if ($isDigits) {
                $query->orWhereRaw(self::NORMALIZED_TAG." like ? escape '!'", ['%'.self::escapeLike($code)]);
            }

            $query->orWhereHas('qrTag', function (Builder $query) use ($qrCodes): void {
                $query->whereRaw('lower(qr_tags.code) in ('.implode(', ', array_fill(0, count($qrCodes), '?')).')', $qrCodes);
            });
        });
    }

    /**
     * One free-text word: tag, name, description, coat colour, breed name or alias.
     *
     * @param  Builder<Animal>  $query
     */
    private function whereTerm(Builder $query, string $term): void
    {
        $like = '%'.self::escapeLike(mb_strtolower($term)).'%';

        $query->where(function (Builder $query) use ($like): void {
            foreach (['animals.tag_number', 'animals.name', 'animals.description', 'animals.coat_color'] as $column) {
                $query->orWhereRaw("lower({$column}) like ? escape '!'", [$like]);
            }

            $query->orWhereHas('breed', function (Builder $query) use ($like): void {
                $query->whereRaw("lower(breeds.name) like ? escape '!'", [$like])
                    ->orWhereRaw("lower(cast(breeds.aliases as char)) like ? escape '!'", [$like]);
            });
        });
    }

    /**
     * Exact code first, then available before booked, then the sort intent, then text relevance
     * (tag > breed > name > description), then newest arrivals.
     *
     * @param  Builder<Animal>  $query
     */
    private function orderByRelevance(Builder $query, SearchCriteria $criteria): void
    {
        if ($criteria->code !== null) {
            $query->orderByRaw('case when '.self::NORMALIZED_TAG.' = ? then 0 else 1 end', [$criteria->code]);
        }

        $query->orderByRaw(
            'case when animals.status = ? then 0 else 1 end',
            [AnimalStatus::Available->value],
        );

        match ($criteria->sort) {
            SearchSort::PriceAsc => $query
                ->orderByRaw('case when coalesce(animals.price_min, animals.price_max) is null then 1 else 0 end')
                ->orderByRaw('coalesce(animals.price_min, animals.price_max) asc'),
            SearchSort::PriceDesc => $query
                ->orderByRaw('case when coalesce(animals.price_max, animals.price_min) is null then 1 else 0 end')
                ->orderByRaw('coalesce(animals.price_max, animals.price_min) desc'),
            SearchSort::WeightDesc, SearchSort::WeightAsc => $query
                ->addSelect(['search_weight_kg' => $this->latestWeightSubquery()])
                ->orderByRaw('case when search_weight_kg is null then 1 else 0 end')
                ->orderBy('search_weight_kg', $criteria->sort === SearchSort::WeightDesc ? 'desc' : 'asc'),
            SearchSort::Newest, null => null,
        };

        if ($criteria->terms !== []) {
            [$scoreSql, $bindings] = $this->relevanceScore($criteria->terms);
            $query->orderByRaw("({$scoreSql}) desc", $bindings);
        }

        $query->orderByDesc('animals.arrived_at')->orderByDesc('animals.id');
    }

    /**
     * @param  list<string>  $terms
     * @return array{0: string, 1: list<string>}
     */
    private function relevanceScore(array $terms): array
    {
        $parts = [];
        $bindings = [];

        foreach ($terms as $term) {
            $escaped = self::escapeLike(mb_strtolower($term));
            $parts[] = "(case when lower(animals.tag_number) like ? escape '!' then 8 else 0 end)";
            $parts[] = "(case when exists (select 1 from breeds where breeds.id = animals.breed_id and lower(breeds.name) like ? escape '!') then 4 else 0 end)";
            $parts[] = "(case when lower(animals.name) like ? escape '!' then 3 else 0 end)";
            $parts[] = "(case when lower(animals.description) like ? escape '!' then 1 else 0 end)";
            array_push($bindings, '%'.$escaped, '%'.$escaped.'%', '%'.$escaped.'%', '%'.$escaped.'%');
        }

        return [implode(' + ', $parts), $bindings];
    }

    /**
     * Weight of the most recent weighing (respects the WeightRecord model's scopes).
     *
     * @return Builder<WeightRecord>
     */
    private function latestWeightSubquery(): Builder
    {
        return WeightRecord::query()
            ->select('weight_records.weight_kg')
            ->whereColumn('weight_records.animal_id', 'animals.id')
            ->orderByDesc('weight_records.weighed_at')
            ->orderByDesc('weight_records.id')
            ->limit(1);
    }

    private static function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}
