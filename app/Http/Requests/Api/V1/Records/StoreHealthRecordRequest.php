<?php

namespace App\Http\Requests\Api\V1\Records;

use App\Enums\HealthCategory;
use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Models\HealthRecord;
use Illuminate\Validation\Rule;

/**
 * Record a treatment that was done (type=done, performed_at ≤ today, optional
 * next_scheduled_for) or schedule a future task (type=scheduled, scheduled_for ≥ today).
 */
class StoreHealthRecordRequest extends ApiFormRequest
{
    use HealthRecordMessages;

    public function authorize(): bool
    {
        return $this->user()?->can('create', HealthRecord::class) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $isDone = $this->input('type') === 'done';
        $isScheduled = $this->input('type') === 'scheduled';

        return [
            'type' => ['required', Rule::in(['done', 'scheduled'])],
            'category' => ['required', Rule::enum(HealthCategory::class)],
            'title' => ['required', 'string', 'max:150'],
            'performed_at' => $isDone ? ['bail', 'required', 'date', 'before_or_equal:today'] : ['prohibited'],
            'scheduled_for' => $isScheduled ? ['bail', 'required', 'date', 'after_or_equal:today'] : ['prohibited'],
            'next_scheduled_for' => $isDone ? ['bail', 'nullable', 'date', 'after:today'] : ['prohibited'],
            'is_public' => ['sometimes', 'boolean'],
            ...$this->detailRules(),
        ];
    }
}
