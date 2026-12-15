<?php

namespace App\Http\Requests\Api\V1\Records;

use App\Enums\Species;
use App\Models\Animal;
use App\Models\WeightRecord;

class StoreWeightRecordRequest extends WeightRecordRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', WeightRecord::class) ?? false;
    }

    protected function species(): Species
    {
        /** @var Animal $animal */
        $animal = $this->route('animal');

        return $animal->species;
    }
}
