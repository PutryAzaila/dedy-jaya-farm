<?php

namespace App\Repositories\Eloquent;

use App\Data\Sales\BuyerData;
use App\Models\Buyer;
use App\Repositories\Contracts\BuyerRepository;
use App\Support\WhatsappNumber;

class EloquentBuyerRepository implements BuyerRepository
{
    /**
     * The lookup uses the same normalized form the model stores, so "0812…" and "+62 812…" find one buyer.
     */
    public function upsertByWhatsapp(BuyerData $data, bool $refreshDetails = true): Buyer
    {
        $buyer = Buyer::query()->createOrFirst(
            ['whatsapp' => WhatsappNumber::normalize($data->whatsapp) ?? $data->whatsapp],
            ['name' => $data->name, 'address' => $data->address],
        );

        if ($buyer->wasRecentlyCreated) {
            return $buyer;
        }

        if ($refreshDetails) {
            $buyer->name = $data->name;
        }

        if ($data->address !== null && ($refreshDetails || blank($buyer->address))) {
            $buyer->address = $data->address;
        }

        $buyer->save();

        return $buyer;
    }
}
