<?php

namespace App\Http\Requests\Api\V1\Animals;

use App\Enums\Species;
use App\Models\Animal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Add a breed from the animal form ("Tambah ras …"). Anyone who may create or edit animals may add one.
 */
class StoreBreedRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->can('create', Animal::class) || $user->can('animals.update'));
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => preg_replace('/\s+/u', ' ', trim($this->input('name')))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'species' => ['required', Rule::enum(Species::class)],
            'name' => ['required', 'string', 'min:2', 'max:100'],
        ];
    }

    /**
     * The breed slug comes from the name, so the name needs at least one letter or digit.
     *
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $validator->errors()->has('name') && Str::slug((string) $this->input('name')) === '') {
                    $validator->errors()->add('name', 'Nama ras harus berisi huruf atau angka.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'species.required' => 'Pilih jenis ternak dulu.',
            'species.enum' => 'Jenis ternak tidak dikenal.',
            'name.required' => 'Nama ras wajib diisi.',
            'name.min' => 'Nama ras paling sedikit 2 huruf.',
            'name.max' => 'Nama ras paling panjang 100 karakter.',
        ];
    }

    public function species(): Species
    {
        return Species::from($this->validated('species'));
    }
}
