<?php

namespace App\Http\Requests\Api\V1\Records;

use App\Http\Requests\Api\V1\ApiFormRequest;

class SkipHealthTaskRequest extends ApiFormRequest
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
