<?php

namespace App\Repositories\Eloquent;

use App\Enums\AnimalStatus;
use App\Models\Animal;
use App\Models\BookingRequest;
use App\Models\QrTag;
use App\Repositories\Contracts\SettingsLookupRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentSettingsLookupRepository implements SettingsLookupRepository
{
    /**
     * @return Collection<int, Animal>
     */
    public function featuredCandidates(?string $search, int $limit): Collection
    {
        $search = trim((string) $search);

        return Animal::query()
            ->where('status', AnimalStatus::Available->value)
            ->where('is_published', true)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

                $query->where(fn (Builder $inner) => $inner
                    ->where('name', 'like', $like)
                    ->orWhere('tag_number', 'like', $like));
            })
            ->with('coverPhoto')
            ->orderByDesc('arrived_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Animal>
     */
    public function animalsInOrder(array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        $animals = Animal::query()->whereKey($ids)->with('coverPhoto')->get()->keyBy('id');

        return (new Collection($ids))
            ->map(fn (int $id): ?Animal => $animals->get($id))
            ->filter()
            ->values();
    }

    public function countQrTags(): int
    {
        return QrTag::query()->count();
    }

    public function firstQrCode(): ?string
    {
        return QrTag::query()->orderBy('id')->value('code');
    }

    public function countPendingBookingRequests(): int
    {
        return BookingRequest::query()->pending()->whereHas('animal', fn (Builder $animal) => $animal->withoutTrashed())->count();
    }
}
