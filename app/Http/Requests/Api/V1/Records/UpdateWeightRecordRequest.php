<?php

namespace App\Http\Requests\Api\V1\Records;

use App\Enums\Species;
use App\Models\WeightRecord;

class UpdateWeightRecordRequest extends WeightRecordRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('weightRecord')) ?? false;
    }

    protected function species(): Species
    {
        /** @var WeightRecord $record */
        $record = $this->route('weightRecord');

        return $record->animal->species;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'remove_photo' => ['sometimes', 'boolean'],
        ];
    }
}
