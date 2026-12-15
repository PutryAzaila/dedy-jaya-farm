<?php

namespace App\Data;

use App\Enums\AnimalStatus;
use App\Enums\CatalogSort;
use App\Enums\Gender;
use App\Enums\Species;

/**
 * Filters of the public catalog. Built strictly from validated API input, or leniently
 * from a web query string (invalid values are dropped instead of failing the page).
 */
final readonly class CatalogFilters
{
    public const int DEFAULT_PER_PAGE = 12;

    public const int MAX_PER_PAGE = 48;

    /** Statuses the public catalog may be asked for (archived never). */
    public const array PUBLIC_STATUSES = ['available', 'booked', 'sold'];

    public function __construct(
        public ?Species $species = null,
        public ?string $breed = null,
        public ?Gender $gender = null,
        public ?float $weightMin = null,
        public ?float $weightMax = null,
        public ?int $priceMin = null,
        public ?int $priceMax = null,
        public bool $qurban = false,
        public ?AnimalStatus $status = null,
        public CatalogSort $sort = CatalogSort::Newest,
        public int $perPage = self::DEFAULT_PER_PAGE,
    ) {}

    /**
     * @param  array<string, mixed>  $input  validated input (see ListPublicAnimalsRequest)
     */
    public static function fromValidated(array $input): self
    {
        return self::fromQuery($input);
    }

    /**
     * Lenient parsing for web pages: unknown or malformed values are ignored.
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

        $status = $string('status');
        $priceMin = $number('price_min');
        $priceMax = $number('price_max');
        $perPage = (int) ($number('per_page') ?? self::DEFAULT_PER_PAGE);

        return new self(
            species: $species ?? self::parseSpecies($string('species')),
            breed: $string('breed'),
            gender: Gender::tryFrom((string) $string('gender')),
            weightMin: $number('weight_min'),
            weightMax: $number('weight_max'),
            priceMin: $priceMin === null ? null : (int) $priceMin,
            priceMax: $priceMax === null ? null : (int) $priceMax,
            qurban: filter_var($query['qurban'] ?? false, FILTER_VALIDATE_BOOLEAN),
            status: in_array($status, self::PUBLIC_STATUSES, true) ? AnimalStatus::from($status) : null,
            sort: CatalogSort::tryFrom((string) $string('sort')) ?? CatalogSort::Newest,
            perPage: max(1, min(self::MAX_PER_PAGE, $perPage)),
        );
    }

    /**
     * Accepts the enum value (cow/goat) or the Indonesian URL prefix (sapi/kambing).
     */
    public static function parseSpecies(?string $value): ?Species
    {
        if ($value === null) {
            return null;
        }

        return Species::tryFrom($value) ?? Species::fromUrlPrefix($value);
    }

    /**
     * Whether the visitor narrowed the list (used to noindex filtered catalog pages).
     */
    public function isFiltered(): bool
    {
        return $this->breed !== null || $this->gender !== null || $this->weightMin !== null || $this->weightMax !== null
            || $this->priceMin !== null || $this->priceMax !== null || $this->qurban || $this->sort !== CatalogSort::Newest;
    }

    /**
     * Query-string representation (for links and the JS client), without empty values.
     *
     * @return array<string, string|int|float>
     */
    public function toQuery(): array
    {
        return array_filter([
            'species' => $this->species?->value,
            'breed' => $this->breed,
            'gender' => $this->gender?->value,
            'weight_min' => $this->weightMin,
            'weight_max' => $this->weightMax,
            'price_min' => $this->priceMin,
            'price_max' => $this->priceMax,
            'qurban' => $this->qurban ? 1 : null,
            'status' => $this->status?->value,
            'sort' => $this->sort === CatalogSort::Newest ? null : $this->sort->value,
        ], fn (mixed $value): bool => $value !== null);
    }
}
