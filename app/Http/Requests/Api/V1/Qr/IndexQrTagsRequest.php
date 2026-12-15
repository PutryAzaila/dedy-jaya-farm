<?php

namespace App\Http\Requests\Api\V1\Qr;

use App\Data\Qr\QrTagFilters;
use App\Enums\QrTagFilter;
use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Models\QrTag;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class IndexQrTagsRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', QrTag::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(QrTagFilter::class)],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status' => 'Pilihan tampilan QR tidak dikenal.',
            'q.max' => 'Kata pencarian terlalu panjang.',
        ];
    }

    public function filters(): QrTagFilters
    {
        return new QrTagFilters(
            status: QrTagFilter::tryFrom((string) $this->validated('status')) ?? QrTagFilter::All,
            search: $this->validated('q'),
            perPage: (int) ($this->validated('per_page') ?? 20),
        );
    }
}
