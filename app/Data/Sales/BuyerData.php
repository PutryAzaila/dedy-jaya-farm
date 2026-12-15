<?php

namespace App\Data\Sales;

/**
 * Buyer contact as typed by staff or a visitor. The WhatsApp number is already
 * normalized to international digits (62…), which identifies the buyer.
 */
final readonly class BuyerData
{
    public function __construct(
        public string $name,
        public string $whatsapp,
        public ?string $address = null,
    ) {}
}
