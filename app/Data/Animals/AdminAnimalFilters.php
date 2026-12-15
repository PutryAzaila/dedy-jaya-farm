<?php

namespace App\Data\Animals;

use App\Enums\AnimalStatus;
use App\Enums\Species;

/**
 * Filters of the dashboard "Ternak" list.
 *
 * status: "active" (available + booked, default), "all" (every non-deleted animal)
 * or a single AnimalStatus value.
 */
readonly class AdminAnimalFilters
{
    public const string STATUS_ACTIVE = 'active';

    public const string STATUS_ALL = 'all';

    public const int DEFAULT_PER_PAGE = 20;

    public const string SORT_DEFAULT = 'terbaru';

    public const string SORT_LONGEST_NOT_WEIGHED = 'lama_belum_ditimbang';

    public const string SORT_TAG_NUMBER = 'nomor';

    /** Sortable table columns (`sort_by`): the only values the API accepts. */
    public const array SORTABLE_COLUMNS = ['tag_number', 'name', 'breed', 'weight', 'age', 'price', 'arrived_at', 'status'];

    public const array SORT_DIRECTIONS = ['asc', 'desc'];

    public function __construct(
        public ?Species $species = null,
        public string $status = self::STATUS_ACTIVE,
        public ?string $search = null,
        public ?int $breedId = null,
        public int $perPage = self::DEFAULT_PER_PAGE,
        public string $sort = self::SORT_DEFAULT,
        public ?string $sortBy = null,
        public string $sortDirection = 'asc',
    ) {}

    /**
     * @return list<string> accepted values of the sort option
     */
    public static function sortOptions(): array
    {
        return [self::SORT_DEFAULT, self::SORT_LONGEST_NOT_WEIGHED, self::SORT_TAG_NUMBER];
    }

    /**
     * @return list<string> accepted values of the status filter
     */
    public static function statusOptions(): array
    {
        return [self::STATUS_ACTIVE, self::STATUS_ALL, ...array_map(fn (AnimalStatus $status): string => $status->value, AnimalStatus::cases())];
    }

    /**
     * @return list<AnimalStatus>|null null = no status restriction
     */
    public function statuses(): ?array
    {
        return match ($this->status) {
            self::STATUS_ALL => null,
            self::STATUS_ACTIVE => AnimalStatus::catalogStatuses(),
            default => [AnimalStatus::from($this->status)],
        };
    }
}
