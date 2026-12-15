<?php

namespace App\Repositories\Contracts;

use App\Repositories\Eloquent\EloquentQrScanRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Support\Carbon;

/**
 * Anonymous scan log (count only, no personal data).
 */
#[Bind(EloquentQrScanRepository::class)]
interface QrScanRepository
{
    public function existsForTag(int $tagId): bool;

    public function record(int $tagId, ?int $animalId, Carbon $scannedAt): void;

    /**
     * @return array{total: int, last_30_days: int}
     */
    public function totals(): array;

    /**
     * Scans recorded while the tag pointed at this animal.
     *
     * @return array{total: int, last_30_days: int, last_scanned_at: ?Carbon}
     */
    public function summaryForAnimal(int $animalId): array;
}
