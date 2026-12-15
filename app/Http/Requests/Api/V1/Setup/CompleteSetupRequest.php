<?php

namespace App\Http\Requests\Api\V1\Setup;

use App\Data\Setup\SetupData;
use Illuminate\Foundation\Http\FormRequest;

class CompleteSetupRequest extends FormRequest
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
