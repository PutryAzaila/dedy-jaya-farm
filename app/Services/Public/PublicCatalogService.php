<?php

namespace App\Services\Public;

use App\Data\CatalogFilters;
use App\Enums\AnimalStatus;
use App\Enums\Species;
use App\Models\Animal;
use App\Models\Breed;
use App\Models\HealthRecord;
use App\Models\WeightRecord;
use App\Repositories\Contracts\PublicCatalogRepository;
use App\Services\Seo\SeoCache;
use App\Services\SettingsService;
use App\Support\WhatsappNumber;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Business rules of the public website: what is visible, featured animals, similar
 * animals, weight progress summary, WhatsApp texts and booking-request eligibility.
 */
class PublicCatalogService
{
    public const int FEATURED_MAX = 9;

    public const int FEATURED_FALLBACK = 6;

    public const int SIMILAR_LIMIT = 4;

    /** Request-local memo of the public health list (page and resource both need it). */
    private const string PUBLIC_HEALTH_RELATION = 'publicHealthRecords';

    public function __construct(
        private readonly PublicCatalogRepository $catalog,
        private readonly SettingsService $settings,
    ) {}

    /**
     * @return LengthAwarePaginator<int, Animal>
     */
    public function catalog(CatalogFilters $filters, string $path): LengthAwarePaginator
    {
        return $this->catalog->paginate($filters, $path)->withQueryString();
    }

    /**
     * @throws NotFoundHttpException when the animal is unpublished, archived, deleted or unknown
     */
    public function findVisible(string $slug): Animal
    {
        return $this->catalog->findVisibleBySlug($slug)
            ?? throw new NotFoundHttpException('Ternak tidak ditemukan.');
    }

    /**
     * @return Collection<int, WeightRecord>
     */
    public function weights(Animal $animal): Collection
    {
        if (! $animal->relationLoaded('weightRecords')) {
            $animal->setRelation('weightRecords', $this->catalog->weightRecords($animal));
        }

        return $animal->getRelation('weightRecords');
    }

    /**
     * @return Collection<int, HealthRecord>
     */
    public function health(Animal $animal): Collection
    {
        if (! $animal->relationLoaded(self::PUBLIC_HEALTH_RELATION)) {
            $animal->setRelation(self::PUBLIC_HEALTH_RELATION, $this->catalog->publicHealthRecords($animal));
        }

        return $animal->getRelation(self::PUBLIC_HEALTH_RELATION);
    }

    /**
     * Progress between the first and the latest weighing.
     *
     * @return array{first_kg: ?float, latest_kg: ?float, gain_kg: ?float, days: ?int, average_daily_gain_kg: ?float, records_count: int, latest_at: ?string}
     */
    public function weightSummary(Animal $animal): array
    {
        $records = $this->weights($animal);
        $first = $records->first();
        $latest = $records->last();

        if ($first === null || $latest === null) {
            return ['first_kg' => null, 'latest_kg' => null, 'gain_kg' => null, 'days' => null, 'average_daily_gain_kg' => null, 'records_count' => 0, 'latest_at' => null];
        }

        $days = (int) $first->weighed_at->diffInDays($latest->weighed_at);
        $gain = round((float) $latest->weight_kg - (float) $first->weight_kg, 2);

        return [
            'first_kg' => (float) $first->weight_kg,
            'latest_kg' => (float) $latest->weight_kg,
            'gain_kg' => $records->count() > 1 ? $gain : null,
            'days' => $records->count() > 1 ? $days : null,
            'average_daily_gain_kg' => $days > 0 ? round($gain / $days, 2) : null,
            'records_count' => $records->count(),
            'latest_at' => $latest->weighed_at->toDateString(),
        ];
    }

    public function nextHealthTask(Animal $animal): ?HealthRecord
    {
        return $this->health($animal)
            ->first(fn (HealthRecord $record): bool => $record->performed_at === null && $record->scheduled_for !== null);
    }

    /**
     * Featured animals: saved ids (valid, unique, max 9, available only, saved order kept),
     * otherwise the newest available animals.
     *
     * @return Collection<int, Animal>
     */
    public function featured(): Collection
    {
        $ids = collect((array) $this->settings->get('home_featured_animal_ids'))
            ->filter(fn (mixed $id): bool => is_numeric($id) && (int) $id > 0)
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->take(self::FEATURED_MAX)
            ->values()
            ->all();

        $animals = $this->catalog->availableByIds($ids);

        return $animals->isNotEmpty() ? $animals : $this->catalog->newestAvailable(self::FEATURED_FALLBACK);
    }

    /**
     * @return Collection<int, Animal>
     */
    public function similar(Animal $animal): Collection
    {
        return $this->catalog->similar($animal, self::SIMILAR_LIMIT);
    }

    /**
     * @return Collection<int, Breed>
     */
    public function breeds(?Species $species): Collection
    {
        return $this->catalog->breeds($species);
    }

    /**
     * Cached counters for the home page (refreshed when animals or records change).
     *
     * @return array{available: int, cows: int, goats: int, weight_records: int, health_records: int, sold: int}
     */
    public function stats(): array
    {
        return Cache::flexible(SeoCache::HOME_STATS, [300, 1800], fn (): array => $this->catalog->stats());
    }

    public function isBookingRequestAllowed(Animal $animal): bool
    {
        return $animal->status === AnimalStatus::Available && $this->settings->isBookingRequestsEnabled();
    }

    public function whatsappMessage(Animal $animal): string
    {
        return sprintf(
            'Halo %s, saya tertarik dengan %s (%s, nomor %s). Apakah masih tersedia? %s',
            $this->settings->farmName(),
            $animal->display_name,
            $animal->species->label(),
            $animal->tag_number,
            $animal->public_url,
        );
    }

    public function whatsappUrl(?string $message = null): ?string
    {
        $number = $this->settings->whatsapp();

        if (blank($number)) {
            return null;
        }

        return WhatsappNumber::link(WhatsappNumber::normalize($number) ?? $number, $message);
    }
}
