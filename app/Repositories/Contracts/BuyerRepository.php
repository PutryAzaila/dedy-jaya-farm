<?php

namespace App\Repositories\Contracts;

use App\Data\Sales\BuyerData;
use App\Models\Buyer;
use App\Repositories\Eloquent\EloquentBuyerRepository;
use Illuminate\Container\Attributes\Bind;

/**
 * Buyers are identified by their normalized WhatsApp number (one row per number).
 */
#[Bind(EloquentBuyerRepository::class)]
interface BuyerRepository
{
    /**
     * Find the buyer by WhatsApp or create them. With $refreshDetails the saved name/address are
     * replaced by the new ones (staff input); otherwise only a missing address is filled (public input).
     * A null address never erases a saved one.
     */
    public function upsertByWhatsapp(BuyerData $data, bool $refreshDetails = true): Buyer;
}
