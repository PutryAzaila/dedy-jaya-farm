<?php

namespace App\Repositories\Eloquent;

use App\Enums\AnimalStatus;
use App\Enums\HealthTaskGroup;
use App\Enums\Species;
use App\Models\Animal;
use App\Models\HealthRecord;
use App\Repositories\Contracts\HealthRecordRepository;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentHealthRecordRepository implements HealthRecordRepository
{
    public function forAnimal(Animal $animal): Collection
    {
        return $animal->healthRecords()->with('creator:id,name')->get();
    }

    public function findForAliveAnimal(int $id, bool $trashed = false): ?HealthRecord
    {
        return HealthRecord::query()
            ->when($trashed, fn (Builder $query) => $query->onlyTrashed())
            ->whereKey($id)
            ->whereHas('animal', fn (Builder $query) => $query->whereNull('deleted_at'))
            ->first();
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, HealthRecord>
     */
    public function findManyForAliveAnimals(array $ids): Collection
    {
        return HealthRecord::query()
            ->whereKey($ids)
            ->whereHas('animal', fn (Builder $query) => $query->whereNull('deleted_at'))
            ->with('animal')
            ->get()
            ->keyBy('id');
    }

    public function lockForUpdate(HealthRecord $record): HealthRecord
    {
        return HealthRecord::query()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();
    }

    public function paginateGroup(HealthTaskGroup $group, CarbonInterface $today, ?Species $species, ?string $search, int $perPage): LengthAwarePaginator
    {
        $query = $this->groupQuery($group, $today, $species, $search)
            ->with(['animal' => fn ($query) => $query->with(['coverPhoto', 'breed:id,name'])]);

        if ($group === HealthTaskGroup::Done) {
            $query->orderByRaw('coalesce(performed_at, skipped_at) desc')->orderByDesc('id');
        } else {
            $query->orderBy('scheduled_for')->orderBy('id');
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function countGroups(CarbonInterface $today, ?Species $species, ?string $search): array
    {
        $counts = [];

        foreach (HealthTaskGroup::cases() as $group) {
            $counts[$group->value] = $this->groupQuery($group, $today, $species, $search)->count();
        }

        return $counts;
    }

    /**
     * @return Builder<HealthRecord>
     */
    private function groupQuery(HealthTaskGroup $group, CarbonInterface $today, ?Species $species, ?string $search): Builder
    {
        $query = HealthRecord::query()->whereHas('animal', function (Builder $animal) use ($species, $search): void {
            $animal->whereNull('deleted_at')
                ->whereIn('status', [AnimalStatus::Available->value, AnimalStatus::Booked->value])
                ->when($species, fn (Builder $query) => $query->where('species', $species->value))
                ->when($search, function (Builder $query, string $term): void {
                    $like = '%'.addcslashes($term, '%_\\').'%';
                    $query->where(fn (Builder $match) => $match->where('tag_number', 'like', $like)->orWhere('name', 'like', $like));
                });
        });

        if ($group === HealthTaskGroup::Done) {
            $since = $today->copy()->startOfDay()->subDays(HealthTaskGroup::DONE_LOOKBACK_DAYS);

            return $query->where(fn (Builder $done) => $done
                ->whereDate('performed_at', '>=', $since->toDateString())
                ->orWhere(fn (Builder $skipped) => $skipped->whereNull('performed_at')->where('skipped_at', '>=', $since)));
        }

        [$from, $to] = $group->scheduledWindow($today);

        return $query->openTasks()
            ->when($from, fn (Builder $query) => $query->whereDate('scheduled_for', '>=', $from))
            ->when($to, fn (Builder $query) => $query->whereDate('scheduled_for', '<=', $to));
    }

    public function create(array $attributes): HealthRecord
    {
        return HealthRecord::query()->create($attributes);
    }

    public function update(HealthRecord $record, array $attributes): HealthRecord
    {
        $record->update($attributes);

        return $record;
    }

    public function delete(HealthRecord $record): void
    {
        $record->delete();
    }

    public function restore(HealthRecord $record): void
    {
        $record->restore();
    }
}
