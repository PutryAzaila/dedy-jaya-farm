<?php

namespace App\Data\Qr;

use App\Enums\QrTagFilter;

/**
 * Filters for the QR tag list (dashboard /dashboard/qr).
 */
final readonly class QrTagFilters
{
    public function __construct(
        public QrTagFilter $status = QrTagFilter::All,
        public ?string $search = null,
        public int $perPage = 20,
    ) {}
}
