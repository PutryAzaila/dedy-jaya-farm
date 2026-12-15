<?php

namespace App\Http\Requests\Api\V1\Setup;

use App\Data\Setup\SetupData;
use App\Http\Requests\Api\V1\ApiFormRequest;

class CompleteSetupRequest extends ApiFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return SetupData::rules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return SetupData::messages();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return SetupData::attributes();
    }

    public function toData(): SetupData
    {
        return SetupData::fromArray($this->validated());
    }
}
