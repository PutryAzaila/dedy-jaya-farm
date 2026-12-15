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

    public function __construct(
        public ?Species $species = null,
        public string $status = self::STATUS_ACTIVE,
        public ?string $search = null,
        public ?int $breedId = null,
        public int $perPage = self::DEFAULT_PER_PAGE,
    ) {}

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
