<?php

namespace App\Data\Sales;

use App\Models\Sale;

/**
 * Outcome of marking an animal sold: the sale plus the QR code released from the animal (if any).
 */
final readonly class SaleResult
{
    public function __construct(
        public Sale $sale,
        public ?string $releasedQrCode = null,
    ) {}
}
