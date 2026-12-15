<?php

namespace App\Data\Search;

use App\Enums\AnimalStatus;
use App\Enums\CatalogSort;
use App\Enums\Gender;
use App\Enums\SearchSort;
use App\Enums\Species;

/**
 * Explicit filters of the species catalog toolbar (/sapi, /kambing): the species scope plus the
 * "Saring" panel, the "Siap qurban" chip and "Urutkan". They are laid over the criteria parsed
 * from the search words: a filter that is set always wins and is never relaxed.
 */
final readonly class SearchFilters
{
    /** Statuses a visitor may narrow the catalog to (sold animals live on /terjual). */
    public const array STATUSES = ['available', 'booked'];

    public function __construct(
        public ?Species $species = null,
        public ?string $breed = null,
        public ?Gender $gender = null,
        public ?float $weightMin = null,
        public ?float $weightMax = null,
        public ?int $priceMin = null,
        public ?int $priceMax = null,
        public ?int $ageMin = null,
        public ?int $ageMax = null,
        public ?AnimalStatus $status = null,
        public bool $qurban = false,
        public ?CatalogSort $sort = null,
    ) {}

    /**
     * Lenient parsing (web query strings and validated API input): malformed values are dropped
     * and reversed ranges are swapped. A forced species (the page's own) always wins.
     *
     * @param  array<string, mixed>  $query
     */
    public static function fromQuery(array $query, ?Species $species = null): self
    {
        $number = fn (string $key): ?float => isset($query[$key]) && is_numeric($query[$key]) && (float) $query[$key] >= 0
            ? (float) $query[$key]
            : null;
        $string = fn (string $key): ?string => isset($query[$key]) && is_string($query[$key]) && trim($query[$key]) !== ''
            ? trim($query[$key])
            : null;
        $integer = fn (string $key): ?int => ($value = $number($key)) === null ? null : (int) $value;
        $ordered = fn (mixed $min, mixed $max): array => $min !== null && $max !== null && $max < $min ? [$max, $min] : [$min, $max];

        [$weightMin, $weightMax] = $ordered($number('weight_min'), $number('weight_max'));
        [$priceMin, $priceMax] = $ordered($integer('price_min'), $integer('price_max'));
        [$ageMin, $ageMax] = $ordered($integer('age_min'), $integer('age_max'));
        $status = $string('status');
        $speciesValue = $string('species');

        return new self(
            species: $species ?? ($speciesValue === null ? null : (Species::tryFrom($speciesValue) ?? Species::fromUrlPrefix($speciesValue))),
            breed: $string('breed'),
            gender: Gender::tryFrom((string) $string('gender')),
            weightMin: $weightMin,
            weightMax: $weightMax,
            priceMin: $priceMin,
            priceMax: $priceMax,
            ageMin: $ageMin,
            ageMax: $ageMax,
            status: in_array($status, self::STATUSES, true) ? AnimalStatus::from($status) : null,
            qurban: filter_var($query['qurban'] ?? false, FILTER_VALIDATE_BOOLEAN),
            sort: CatalogSort::tryFrom((string) $string('sort')),
        );
    }

    /**
     * Whether the visitor narrowed or re-sorted the list (the species scope does not count).
     */
    public function isFiltered(): bool
    {
        return $this->toQuery() !== [];
    }

    /**
     * Query-string form without the species (it is the page path) and without empty values.
     *
     * @return array<string, string|int|float>
     */
    public function toQuery(): array
    {
        return array_filter([
            'breed' => $this->breed,
            'gender' => $this->gender?->value,
            'weight_min' => $this->weightMin,
            'weight_max' => $this->weightMax,
            'price_min' => $this->priceMin,
            'price_max' => $this->priceMax,
            'age_min' => $this->ageMin,
            'age_max' => $this->ageMax,
            'status' => $this->status?->value,
            'qurban' => $this->qurban ? 1 : null,
            'sort' => $this->sort?->value,
        ], fn (mixed $value): bool => $value !== null);
    }

    /**
     * The criteria parsed from the words with every filter that is set laid over it.
     */
    public function applyTo(SearchCriteria $criteria): SearchCriteria
    {
        $changes = array_filter([
            'species' => $this->species,
            'gender' => $this->gender,
            'statuses' => $this->status === null ? null : [$this->status],
            'qurbanOnly' => $this->qurban ? true : null,
            'sort' => $this->searchSort(),
        ], fn (mixed $value): bool => $value !== null);

        if ($this->breed !== null) {
            $changes += ['breedIds' => [], 'breedSlug' => $this->breed];
        }

        if ($this->hasPrice()) {
            $changes += ['priceMin' => $this->priceMin, 'priceMax' => $this->priceMax];
        }

        if ($this->weightMin !== null || $this->weightMax !== null) {
            $changes += ['weightMin' => $this->weightMin, 'weightMax' => $this->weightMax];
        }

        if ($this->ageMin !== null || $this->ageMax !== null) {
            $changes += ['ageMinMonths' => $this->ageMin, 'ageMaxMonths' => $this->ageMax];
        }

        return $changes === [] ? $criteria : $criteria->with($changes);
    }

    /**
     * Interpretation-chip roles whose meaning is decided by a filter instead of the words.
     *
     * @return list<string>
     */
    public function overriddenRoles(): array
    {
        return array_keys(array_filter([
            'species' => $this->species !== null,
            'breed' => $this->breed !== null,
            'gender' => $this->gender !== null,
            'status' => $this->status !== null,
            'qurban' => $this->qurban,
            'price' => $this->hasPrice(),
            'weight' => $this->weightMin !== null || $this->weightMax !== null,
            'age' => $this->ageMin !== null || $this->ageMax !== null,
            'sort' => $this->sort !== null,
        ]));
    }

    private function hasPrice(): bool
    {
        return $this->priceMin !== null || $this->priceMax !== null;
    }

    private function searchSort(): ?SearchSort
    {
        return match ($this->sort) {
            CatalogSort::Newest => SearchSort::Newest,
            CatalogSort::PriceLowest => SearchSort::PriceAsc,
            CatalogSort::PriceHighest => SearchSort::PriceDesc,
            CatalogSort::Heaviest => SearchSort::WeightDesc,
            CatalogSort::Lightest => SearchSort::WeightAsc,
            null => null,
        };
    }
}
