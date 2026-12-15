<?php

namespace App\Data\Sales;

use Carbon\CarbonInterface;

/**
 * Terms of a sale. The buyer is optional when the animal has an active booking
 * (the booking's buyer is then used).
 */
final readonly class SaleData
{
    public function __construct(
        public int $saleAmount,
        public CarbonInterface $soldAt,
        public ?BuyerData $buyer = null,
        public ?string $note = null,
    ) {}
}
