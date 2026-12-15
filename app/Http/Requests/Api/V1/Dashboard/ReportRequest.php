<?php

namespace App\Http\Requests\Api\V1\Dashboard;

use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class ReportRequest extends ApiFormRequest
{
    public const int FIRST_YEAR = 2000;

    /**
     * Authorization is handled by the route's can:dashboard:reports:view middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'year' => ['sometimes', 'integer', 'between:'.self::FIRST_YEAR.','.now()->year],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'year.integer' => 'Tahun laporan tidak valid.',
            'year.between' => 'Tahun laporan tidak valid.',
        ];
    }

    public function year(): int
    {
        return (int) ($this->validated('year') ?? now()->year);
    }
}
