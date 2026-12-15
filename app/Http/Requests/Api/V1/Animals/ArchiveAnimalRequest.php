<?php

namespace App\Http\Requests\Api\V1\Animals;

use App\Enums\ArchiveReason;
use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class ArchiveAnimalRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('archive', $this->route('animal')) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('note'))) {
            $note = trim($this->input('note'));
            $this->merge(['note' => $note === '' ? null : $note]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', Rule::enum(ArchiveReason::class)],
            'note' => ['nullable', 'string', 'max:1000', Rule::requiredIf($this->input('reason') === ArchiveReason::Other->value)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Pilih alasan arsip.',
            'reason.enum' => 'Pilih alasan arsip.',
            'note.required' => 'Tulis keterangan singkat untuk alasan "Lainnya".',
            'note.max' => 'Keterangan paling panjang 1000 karakter.',
        ];
    }

    public function reason(): ArchiveReason
    {
        return ArchiveReason::from($this->validated('reason'));
    }
}
