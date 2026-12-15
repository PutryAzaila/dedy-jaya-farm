<?php

namespace App\Repositories\Contracts;

use App\Data\Animals\AdminAnimalFilters;
use App\Enums\AnimalStatus;
use App\Enums\ArchiveReason;
use App\Models\Animal;
use App\Models\AnimalArchive;
use App\Models\User;
use App\Repositories\Eloquent\EloquentAdminAnimalRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Dashboard-side persistence and querying of animals (supertype + Cow/Goat subtype rows).
 */
#[Bind(EloquentAdminAnimalRepository::class)]
interface AdminAnimalRepository
{
    /**
     * @return LengthAwarePaginator<int, Animal>
     */
    public function paginate(AdminAnimalFilters $filters): LengthAwarePaginator;

    /**
     * Counts for the status chips (species + search filters applied, status filter ignored).
     *
     * @return array{active: int, available: int, booked: int, sold: int, archived: int, all: int}
     */
    public function statusCounts(AdminAnimalFilters $filters): array;

    /**
     * @return LengthAwarePaginator<int, Animal>
     */
    public function paginateTrashed(int $perPage): LengthAwarePaginator;

    /**
     * Animals by id for a bulk action, keyed by id: alive animals, or only trashed ones.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Animal>
     */
    public function findManyForBulk(array $ids, bool $onlyTrashed = false): Collection;

    /**
     * Eager-load everything the admin detail resource needs.
     */
    public function loadDetail(Animal $animal): Animal;

    /**
     * Re-read the animal with a row lock (call inside a transaction).
     */
    public function lockForUpdate(Animal $animal, bool $withTrashed = false): Animal;

    /**
     * @param  array<string, mixed>  $attributes  supertype columns
     * @param  array<string, mixed>  $details  subtype columns
     */
    public function create(array $attributes, array $details): Animal;

    /**
     * @param  array<string, mixed>  $attributes  supertype columns
     * @param  array<string, mixed>|null  $details  subtype columns (null = leave untouched)
     */
    public function update(Animal $animal, array $attributes, ?array $details): Animal;

    public function setStatus(Animal $animal, AnimalStatus $status): void;

    public function softDelete(Animal $animal): void;

    public function restore(Animal $animal): void;

    public function recordInitialWeight(Animal $animal, float $weightKg, ?User $user): void;

    /**
     * Close the open QR tag assignment of the animal, if any (tag becomes free).
     */
    public function releaseQrTag(Animal $animal): void;

    /**
     * Give a just-restored animal back the tag that the trash action released, when that tag is still free.
     * Call after restore(), passing the animal's former deleted_at. Returns the tag code, or null when nothing was re-attached.
     */
    public function reattachQrTagReleasedByTrash(Animal $animal, Carbon $deletedAt): ?string;

    /**
     * Cancel the active booking of the animal, if any; returns whether one was cancelled.
     */
    public function cancelActiveBooking(Animal $animal, string $reason): bool;

    public function openArchive(Animal $animal, ArchiveReason $reason, ?string $note, AnimalStatus $previousStatus, ?User $user): AnimalArchive;

    public function closeOpenArchive(Animal $animal, ?User $user): void;
}
