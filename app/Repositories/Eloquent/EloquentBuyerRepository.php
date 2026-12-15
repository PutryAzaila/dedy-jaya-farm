<?php

namespace App\Repositories\Eloquent;

use App\Data\Sales\BuyerData;
use App\Models\Buyer;
use App\Repositories\Contracts\BuyerRepository;

class EloquentBuyerRepository implements BuyerRepository
{
    public function upsertByWhatsapp(BuyerData $data, bool $refreshDetails = true): Buyer
    {
        $buyer = Buyer::query()->createOrFirst(
            ['whatsapp' => $data->whatsapp],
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
