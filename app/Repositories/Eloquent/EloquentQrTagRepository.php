<?php

namespace App\Repositories\Eloquent;

use App\Data\Qr\QrTagFilters;
use App\Enums\AnimalStatus;
use App\Enums\QrTagFilter;
use App\Models\Animal;
use App\Models\QrTag;
use App\Models\QrTagAssignment;
use App\Repositories\Contracts\QrTagRepository;
use App\Support\Qr\QrCodeSequence;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentQrTagRepository implements QrTagRepository
{
    /**
     * @return LengthAwarePaginator<int, QrTag>
     */
    public function paginate(QrTagFilters $filters): LengthAwarePaginator
    {
        return QrTag::query()
            ->with('openAssignment.animal.breed')
            ->tap(fn (Builder $query) => $this->withScanAggregates($query))
            ->when($filters->status === QrTagFilter::Assigned, fn (Builder $query) => $query->assigned())
            ->when($filters->status === QrTagFilter::Unassigned, fn (Builder $query) => $query->unassigned())
            ->when(filled($filters->search), fn (Builder $query) => $this->applySearch($query, (string) $filters->search))
            ->orderByDesc('id')
            ->paginate($filters->perPage)
            ->withQueryString();
    }

    public function loadForDisplay(QrTag $tag): QrTag
    {
        $tag->loadMissing('openAssignment.animal.breed');
        $tag->load(['assignments' => fn ($query) => $query
            ->with('animal.breed')
            ->orderByDesc('assigned_at')
            ->orderByDesc('id'),
        ]);
        $tag->loadCount([
            'scans',
            'scans as scans_last_30_days_count' => fn (Builder $query) => $query->where('scanned_at', '>=', now()->subDays(30)),
        ]);
        $tag->loadMax('scans', 'scanned_at');

        return $tag;
    }

    public function findByCode(string $code): ?QrTag
    {
        return QrTag::query()
            ->with('openAssignment.animal')
            ->where('code', QrCodeSequence::normalize($code))
            ->first();
    }

    /**
     * @return list<string>
     */
    public function codesStartingWith(string $prefix): array
    {
        return QrTag::query()
            ->where('code', 'like', $prefix.'%')
            ->pluck('code')
            ->all();
    }

    public function codeExists(string $code): bool
    {
        return QrTag::query()->where('code', $code)->exists();
    }

    /**
     * @param  array{code: string, label_note?: ?string}  $attributes
     */
    public function create(array $attributes): QrTag
    {
        return QrTag::query()->create($attributes);
    }

    public function updateNote(QrTag $tag, ?string $note): QrTag
    {
        $tag->update(['label_note' => $note]);

        return $tag;
    }

    public function delete(QrTag $tag): void
    {
        $tag->delete();
    }

    public function hasEverBeenAssigned(QrTag $tag): bool
    {
        return $tag->assignments()->exists();
    }

    public function lockTag(int $tagId): QrTag
    {
        return QrTag::query()->lockForUpdate()->findOrFail($tagId);
    }

    public function findAnimal(int $animalId): Animal
    {
        return Animal::query()->findOrFail($animalId);
    }

    public function lockAnimal(int $animalId): Animal
    {
        return Animal::query()->lockForUpdate()->findOrFail($animalId);
    }

    public function lockOpenAssignmentForTag(int $tagId): ?QrTagAssignment
    {
        return QrTagAssignment::query()
            ->with('animal')
            ->where('qr_tag_id', $tagId)
            ->whereNull('released_at')
            ->lockForUpdate()
            ->first();
    }

    public function lockOpenAssignmentForAnimal(int $animalId): ?QrTagAssignment
    {
        return QrTagAssignment::query()
            ->with('qrTag')
            ->where('animal_id', $animalId)
            ->whereNull('released_at')
            ->lockForUpdate()
            ->first();
    }

    public function createAssignment(int $tagId, int $animalId, ?int $assignedBy): QrTagAssignment
    {
        return QrTagAssignment::query()->create([
            'qr_tag_id' => $tagId,
            'animal_id' => $animalId,
            'assigned_at' => now(),
            'assigned_by' => $assignedBy,
        ]);
    }

    public function releaseAssignment(QrTagAssignment $assignment): void
    {
        $assignment->update(['released_at' => now()]);
    }

    public function currentTagForAnimal(Animal $animal): ?QrTag
    {
        $tag = QrTag::query()
            ->whereHas('assignments', fn (Builder $query) => $query
                ->whereNull('released_at')
                ->where('animal_id', $animal->id))
            ->with('openAssignment.animal.breed')
            ->first();

        if ($tag !== null) {
            $tag->loadCount([
                'scans',
                'scans as scans_last_30_days_count' => fn (Builder $query) => $query->where('scanned_at', '>=', now()->subDays(30)),
            ]);
            $tag->loadMax('scans', 'scanned_at');
        }

        return $tag;
    }

    /**
     * @return Collection<int, QrTagAssignment>
     */
    public function historyForAnimal(Animal $animal): Collection
    {
        return QrTagAssignment::query()
            ->with('qrTag')
            ->where('animal_id', $animal->id)
            ->orderByDesc('assigned_at')
            ->orderByDesc('id')
            ->limit(20)
            ->get();
    }

    /**
     * @return Collection<int, Animal>
     */
    public function availableAnimalOptions(?string $search, bool $withoutTagOnly, int $limit): Collection
    {
        return Animal::query()
            ->withStatus(AnimalStatus::Available)
            ->with(['breed', 'qrTag'])
            ->when(filled($search), fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                ->where('name', 'like', self::containsPattern((string) $search))
                ->orWhere('tag_number', 'like', self::containsPattern((string) $search))))
            ->when($withoutTagOnly, fn (Builder $query) => $query->whereDoesntHave(
                'qrTagAssignments',
                fn (Builder $assignments) => $assignments->whereNull('released_at'),
            ))
            ->orderByDesc('arrived_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, QrTag>
     */
    public function findManyForBulk(array $ids): Collection
    {
        return QrTag::query()->whereKey($ids)->get()->keyBy('id');
    }

    /**
     * @param  list<int>  $animalIds
     * @return array<int, int>
     */
    public function openTagIdsForAnimals(array $animalIds): array
    {
        $tagIds = QrTagAssignment::query()
            ->whereIn('animal_id', $animalIds)
            ->whereNull('released_at')
            ->pluck('qr_tag_id', 'animal_id');

        $ordered = [];

        foreach ($animalIds as $animalId) {
            if ($tagIds->has($animalId)) {
                $ordered[$animalId] = (int) $tagIds->get($animalId);
            }
        }

        return $ordered;
    }

    /**
     * @param  list<int>|null  $ids
     * @return Collection<int, QrTag>
     */
    public function tagsForPrint(?array $ids): Collection
    {
        $query = QrTag::query()->with('openAssignment.animal.breed');

        if ($ids === null) {
            return $query->assigned()->orderBy('code')->get();
        }

        $order = array_flip($ids);

        return $query->whereKey($ids)->get()
            ->sortBy(fn (QrTag $tag): int => $order[$tag->id] ?? PHP_INT_MAX)
            ->values();
    }

    /**
     * @return array{total: int, assigned: int, unassigned: int, animals_without_tag: int}
     */
    public function tagCounts(): array
    {
        $total = QrTag::query()->count();
        $assigned = QrTag::query()->assigned()->count();

        return [
            'total' => $total,
            'assigned' => $assigned,
            'unassigned' => $total - $assigned,
            'animals_without_tag' => Animal::query()
                ->withStatus(AnimalStatus::Available)
                ->whereDoesntHave('qrTagAssignments', fn (Builder $query) => $query->whereNull('released_at'))
                ->count(),
        ];
    }

    private function withScanAggregates(Builder $query): void
    {
        $query->withCount([
            'scans',
            'scans as scans_last_30_days_count' => fn (Builder $scans) => $scans->where('scanned_at', '>=', now()->subDays(30)),
        ])->withMax('scans', 'scanned_at');
    }

    private function applySearch(Builder $query, string $search): void
    {
        $term = trim($search);
        $code = QrCodeSequence::normalize($term);

        $query->where(fn (Builder $inner) => $inner
            ->where('code', 'like', self::containsPattern($code))
            ->orWhere('label_note', 'like', self::containsPattern($term))
            ->orWhereHas('assignments', fn (Builder $assignments) => $assignments
                ->whereNull('released_at')
                ->whereHas('animal', fn (Builder $animal) => $animal->where(fn (Builder $match) => $match
                    ->where('name', 'like', self::containsPattern($term))
                    ->orWhere('tag_number', 'like', self::containsPattern($term))))));
    }

    /**
     * LIKE pattern matching the text anywhere, with % and _ taken literally.
     */
    private static function containsPattern(string $value): string
    {
        return '%'.addcslashes($value, '\\%_').'%';
    }
}
