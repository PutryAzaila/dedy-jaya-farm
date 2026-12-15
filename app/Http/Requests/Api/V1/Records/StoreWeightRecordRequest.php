<?php

namespace App\Http\Requests\Api\V1\Records;

use App\Enums\Species;
use App\Models\Animal;

class StoreWeightRecordRequest extends WeightRecordRequest
{
    protected function species(): Species
    {
        /** @var Animal $animal */
        $animal = $this->route('animal');

        return $animal->species;
    }
}
