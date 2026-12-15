<?php

namespace App\Repositories\Contracts;

use App\Data\CatalogFilters;
use App\Enums\Species;
use App\Models\Animal;
use App\Models\Breed;
use App\Models\HealthRecord;
use App\Models\WeightRecord;
use App\Repositories\Eloquent\EloquentPublicCatalogRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

/**
 * Read-only queries behind the public website, public API, sitemaps and llms.txt.
 * Never returns archived, unpublished or soft-deleted animals.
 */
#[Bind(EloquentPublicCatalogRepository::class)]
interface PublicCatalogRepository
{
    /**
     * Catalog page with card relations eager loaded. Default statuses: available, then booked.
     *
     * @return LengthAwarePaginator<int, Animal>
     */
    public function paginate(CatalogFilters $filters, string $path): LengthAwarePaginator;

    /**
     * A publicly visible animal (available, booked or sold) with detail relations loaded.
     */
    public function findVisibleBySlug(string $slug): ?Animal;

    /**
     * @return Collection<int, WeightRecord> oldest first
     */
    public function weightRecords(Animal $animal): Collection;

    /**
     * Public, non-skipped health records and upcoming scheduled tasks (overdue open tasks
     * are left out until done; cost never selected).
     *
     * @return Collection<int, HealthRecord>
     */
    public function publicHealthRecords(Animal $animal): Collection;

    /**
     * Available animals with the given ids, in the given order.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Animal>
     */
    public function availableByIds(array $ids): Collection;

    /**
     * @return Collection<int, Animal>
     */
    public function newestAvailable(int $limit): Collection;

    /**
     * Catalog animals of the same species (same breed first), excluding the given animal.
     *
     * @return Collection<int, Animal>
     */
    public function similar(Animal $animal, int $limit): Collection;

    /**
     * Breeds with `available_count` (animals currently listed in the catalog).
     *
     * @return Collection<int, Breed>
     */
    public function breeds(?Species $species): Collection;

    /**
     * Counters for the home traceability strip.
     *
     * @return array{available: int, cows: int, goats: int, weight_records: int, health_records: int, sold: int}
     */
    public function stats(): array;

    /**
     * Visible animals for the sitemap with photos and lastmod helpers
     * (weight_records_max_updated_at, health_records_max_updated_at).
     *
     * @return LazyCollection<int, Animal>
     */
    public function sitemapAnimals(): LazyCollection;

    /**
     * Catalog animals for llms.txt; with timelines (weights + public health) when $withTimeline.
     *
     * @return Collection<int, Animal>
     */
    public function llmsAnimals(bool $withTimeline = false): Collection;

    public function latestChange(): ?Carbon;
}
