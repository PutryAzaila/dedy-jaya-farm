<?php

namespace App\Http\Requests\Api\V1\Records;

use App\Http\Requests\Api\V1\BulkActionRequest;
use App\Models\HealthRecord;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Mark several health tasks as done with one performed date (default today). Only records that
 * are not deleted and whose animal is not in the trash. Needs dashboard:health:complete.
 */
class BulkCompleteHealthTasksRequest extends BulkActionRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('complete', HealthRecord::class) ?? false;
    }

    protected function scope(): Exists
    {
        return Rule::exists('health_records', 'id')
            ->withoutTrashed()
            ->where(fn (Builder $query) => $query->whereIn(
                'animal_id',
                fn (Builder $animals) => $animals->select('id')->from('animals')->whereNull('deleted_at'),
            ));
    }

    protected function itemNoun(): string
    {
        return 'jadwal';
    }

    protected function extraRules(): array
    {
        return ['performed_at' => ['bail', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today']];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'performed_at.date_format' => 'Tanggal dikerjakan tidak valid.',
            'performed_at.before_or_equal' => 'Tanggal dikerjakan tidak boleh setelah hari ini.',
        ];
    }
}
