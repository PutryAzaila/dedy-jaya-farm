<?php

namespace App\Http\Requests\Api\V1\Records;

use App\Enums\HealthCategory;
use App\Enums\HealthTaskStatus;
use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Models\HealthRecord;
use Illuminate\Validation\Rule;

/**
 * Edit a health record. Which date may change depends on the record: performed_at for
 * done records, scheduled_for (≥ today) for open tasks, skip_reason for skipped ones.
 */
class UpdateHealthRecordRequest extends ApiFormRequest
{
    use HealthRecordMessages;

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('healthRecord')) ?? false;
    }

    /**
     * An overdue task keeps its (past) date when only other fields are edited: an
     * unchanged scheduled_for is dropped instead of failing the "not before today" rule.
     */
    protected function prepareForValidation(): void
    {
        /** @var HealthRecord $record */
        $record = $this->route('healthRecord');

        if ($record->scheduled_for !== null && $this->input('scheduled_for') === $record->scheduled_for->toDateString()) {
            $this->getInputSource()->remove('scheduled_for');
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var HealthRecord $record */
        $record = $this->route('healthRecord');
        $status = $record->task_status;

        return [
            'category' => ['required', Rule::enum(HealthCategory::class)],
            'title' => ['required', 'string', 'max:150'],
            'performed_at' => $status === HealthTaskStatus::Done ? ['bail', 'sometimes', 'required', 'date', 'before_or_equal:today'] : ['prohibited'],
            'scheduled_for' => $status->isOpen() ? ['bail', 'sometimes', 'required', 'date', 'after_or_equal:today'] : ['prohibited'],
            'skip_reason' => $status === HealthTaskStatus::Skipped ? ['sometimes', 'required', 'string', 'max:255'] : ['prohibited'],
            'is_public' => ['sometimes', 'boolean'],
            ...$this->detailRules(),
        ];
    }
}
