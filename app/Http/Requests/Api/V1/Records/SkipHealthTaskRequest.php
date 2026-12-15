<?php

namespace App\Http\Requests\Api\V1\Records;

use Illuminate\Foundation\Http\FormRequest;

class SkipHealthTaskRequest extends FormRequest
{
    use HealthRecordMessages;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'skip_reason' => ['required', 'string', 'max:255'],
        ];
    }
}
