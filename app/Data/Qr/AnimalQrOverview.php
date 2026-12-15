<?php

namespace App\Data\Qr;

use App\Models\Animal;
use App\Models\QrTag;
use App\Models\QrTagAssignment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Data behind the animal detail "QR" tab.
 */
final readonly class AnimalQrOverview
{
    /**
     * @param  Collection<int, QrTagAssignment>  $history
     * @param  array{total: int, last_30_days: int, last_scanned_at: ?Carbon}  $scans
     */
    public function __construct(
        public Animal $animal,
        public ?QrTag $tag,
        public Collection $history,
        public array $scans,
        public bool $canManage,
        public ?string $attachBlockedReason,
        public string $nextCode,
    ) {}
}
