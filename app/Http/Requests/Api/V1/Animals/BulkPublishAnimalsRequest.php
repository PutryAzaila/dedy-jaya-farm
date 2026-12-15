<?php

namespace App\Http\Requests\Api\V1\Animals;

use App\Http\Requests\Api\V1\BulkActionRequest;
use App\Models\Animal;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Show / hide several animals (not in the trash) on the website. Needs dashboard:animals:publish.
 */
class BulkPublishAnimalsRequest extends BulkActionRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('publish', Animal::class) ?? false;
    }

    protected function scope(): Exists
    {
        return Rule::exists('animals', 'id')->withoutTrashed();
    }

    protected function itemNoun(): string
    {
        return 'ternak';
    }

    protected function extraRules(): array
    {
        return ['is_published' => ['required', 'boolean']];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'is_published.required' => 'Pilih tampilkan atau sembunyikan dari website.',
            'is_published.boolean' => 'Pilih tampilkan atau sembunyikan dari website.',
        ];
    }
}
