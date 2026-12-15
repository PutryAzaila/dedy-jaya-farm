<?php

namespace App\Repositories\Contracts;

use App\Models\Animal;
use App\Repositories\Eloquent\EloquentSettingsLookupRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Support\Collection;

/**
 * Lookups the settings page needs besides the settings themselves
 * (featured-animal picker, QR test helper, booking request counter).
 */
#[Bind(EloquentSettingsLookupRepository::class)]
interface SettingsLookupRepository
{
    /**
     * Available, published animals that may be featured on the home page, matching name or tag number.
     *
     * @return Collection<int, Animal>
     */
    public function featuredCandidates(?string $search, int $limit): Collection;

    /**
     * Animals (any status, not deleted) for the given ids, in the given order; unknown ids are skipped.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Animal>
     */
    public function animalsInOrder(array $ids): Collection;

    public function countQrTags(): int;

    public function firstQrCode(): ?string;

    public function countPendingBookingRequests(): int;
}
