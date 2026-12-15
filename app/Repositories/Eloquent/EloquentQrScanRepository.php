<?php

namespace App\Repositories\Eloquent;

use App\Models\QrScan;
use App\Repositories\Contracts\QrScanRepository;
use Illuminate\Support\Carbon;

class EloquentQrScanRepository implements QrScanRepository
{
    public function existsForTag(int $tagId): bool
    {
        return QrScan::query()->where('qr_tag_id', $tagId)->exists();
    }

    public function record(int $tagId, ?int $animalId, Carbon $scannedAt): void
    {
        QrScan::query()->create([
            'qr_tag_id' => $tagId,
            'animal_id' => $animalId,
            'scanned_at' => $scannedAt,
        ]);
    }

    /**
     * @return array{total: int, last_30_days: int}
     */
    public function totals(): array
    {
        return [
            'total' => QrScan::query()->count(),
            'last_30_days' => QrScan::query()->where('scanned_at', '>=', now()->subDays(30))->count(),
        ];
    }

    /**
     * @return array{total: int, last_30_days: int, last_scanned_at: ?Carbon}
     */
    public function summaryForAnimal(int $animalId): array
    {
        $row = QrScan::query()
            ->where('animal_id', $animalId)
            ->selectRaw('count(*) as total, sum(case when scanned_at >= ? then 1 else 0 end) as recent, max(scanned_at) as last_scanned_at', [now()->subDays(30)])
            ->toBase()
            ->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'last_30_days' => (int) ($row->recent ?? 0),
            'last_scanned_at' => $row?->last_scanned_at ? Carbon::parse($row->last_scanned_at) : null,
        ];
    }
}
