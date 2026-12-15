<?php

namespace App\Data\Sales;

/**
 * Terms of a booking. A null expiry date means "no deadline".
 */
final readonly class BookingData
{
    public function __construct(
        public int $downPayment,
        public ?string $expiresAt,
        public ?string $note = null,
    ) {}
}
