<?php

namespace App\Http\Requests\Api\V1\Records;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Mark a scheduled task as done (performed_at defaults to today) with optional details
 * and an optional follow-up schedule.
 */
class CompleteHealthTaskRequest extends FormRequest
{
    use HealthRecordMessages;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'performed_at' => ['bail', 'nullable', 'date', 'before_or_equal:today'],
            'next_scheduled_for' => ['bail', 'nullable', 'date', 'after:today'],
            ...collect($this->detailRules())->except('youtube_url')->all(),
        ];
    }
}
