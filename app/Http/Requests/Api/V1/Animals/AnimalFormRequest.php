<?php

namespace App\Http\Requests\Api\V1\Animals;

use App\Enums\Gender;
use App\Enums\GoatEarType;
use App\Enums\PermissionKey;
use App\Enums\Species;
use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Shared rules of the animal create/edit form. Subclasses tell which species applies
 * (from input on create, from the animal on update) and which animal to ignore for uniqueness.
 */
abstract class AnimalFormRequest extends ApiFormRequest
{
    public const int MAX_PRICE = 999_999_999_999;

    abstract protected function species(): ?Species;

    abstract protected function ignoredAnimalId(): ?int;

    /**
     * Showing/hiding on the website is its own permission (dashboard:animals:publish): without it
     * the form's is_published value is ignored, so the animal keeps its current visibility.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->user()?->can(PermissionKey::AnimalsPublish->value)) {
            $this->getInputSource()->remove('is_published');
            $this->request->remove('is_published');
            $this->query->remove('is_published');
        }

        if (is_string($this->input('tag_number'))) {
            $this->merge(['tag_number' => mb_strtoupper(trim($this->input('tag_number')))]);
        }

        foreach (['name', 'coat_color', 'description'] as $field) {
            if (is_string($this->input($field))) {
                $value = trim($this->input($field));
                $this->merge([$field => $value === '' ? null : $value]);
            }
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function sharedRules(): array
    {
        $species = $this->species();

        return [
            'tag_number' => [
                'required', 'string', 'max:80',
                Rule::unique('animals', 'tag_number')->ignore($this->ignoredAnimalId()),
            ],
            'name' => ['nullable', 'string', 'max:100'],
            'breed_id' => [
                'required', 'integer',
                Rule::exists('breeds', 'id')->where('species', $species?->value ?? '__none__'),
            ],
            'gender' => ['required', Rule::enum(Gender::class)],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'birth_date_is_estimate' => ['sometimes', 'boolean'],
            'arrived_at' => ['required', 'date', 'before_or_equal:today', ...($this->filled('birth_date') ? ['after_or_equal:birth_date'] : [])],
            'coat_color' => ['nullable', 'string', 'max:50'],
            'price_min' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_PRICE],
            'price_max' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_PRICE, ...($this->filled('price_min') ? ['gte:price_min'] : [])],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_published' => ['sometimes', 'boolean'],
            'qurban_override' => ['nullable', 'boolean'],
            'details' => ['nullable', 'array'],
            ...$this->detailRules($species),
        ];
    }

    /**
     * @return array<string, array<mixed>>
     */
    private function detailRules(?Species $species): array
    {
        return match ($species) {
            Species::Cow => [
                'details.body_condition_score' => ['nullable', 'integer', 'between:1,5'],
                'details.is_nose_roped' => ['sometimes', 'boolean'],
            ],
            Species::Goat => [
                'details.ear_type' => ['nullable', Rule::enum(GoatEarType::class)],
                'details.is_lactating' => ['sometimes', 'boolean'],
            ],
            null => [],
        };
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->species() === Species::Goat
                    && $this->input('gender') === Gender::Male->value
                    && filter_var($this->input('details.is_lactating'), FILTER_VALIDATE_BOOLEAN)) {
                    $validator->errors()->add('details.is_lactating', 'Kambing jantan tidak bisa sedang menyusui.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $species = $this->species();

        return [
            'species.required' => 'Pilih jenis ternak (sapi atau kambing).',
            'species.enum' => 'Pilih jenis ternak (sapi atau kambing).',
            'tag_number.required' => 'Nomor ternak wajib diisi.',
            'tag_number.max' => 'Nomor ternak paling panjang 80 karakter.',
            'tag_number.unique' => 'Nomor ternak ini sudah dipakai. Gunakan nomor lain.',
            'name.max' => 'Nama paling panjang 100 karakter.',
            'breed_id.required' => 'Pilih ras ternak.',
            'breed_id.integer' => 'Pilih ras ternak.',
            'breed_id.exists' => 'Pilih ras yang sesuai dengan jenis ternak.',
            'gender.required' => 'Pilih jenis kelamin.',
            'gender.enum' => 'Pilih jenis kelamin.',
            'birth_date.date' => 'Tanggal lahir tidak valid.',
            'birth_date.before_or_equal' => 'Tanggal lahir tidak boleh setelah hari ini.',
            'arrived_at.required' => 'Tanggal masuk kandang wajib diisi.',
            'arrived_at.date' => 'Tanggal masuk kandang tidak valid.',
            'arrived_at.before_or_equal' => 'Tanggal masuk kandang tidak boleh setelah hari ini.',
            'arrived_at.after_or_equal' => 'Tanggal masuk kandang tidak boleh sebelum tanggal lahir.',
            'coat_color.max' => 'Warna paling panjang 50 karakter.',
            'price_min.integer' => 'Harga harus berupa angka.',
            'price_max.integer' => 'Harga harus berupa angka.',
            'price_min.min' => 'Harga tidak boleh kurang dari 0.',
            'price_max.min' => 'Harga tidak boleh kurang dari 0.',
            'price_min.max' => 'Harga terlalu besar.',
            'price_max.max' => 'Harga terlalu besar.',
            'price_max.gte' => 'Harga tertinggi tidak boleh lebih kecil dari harga terendah.',
            'description.max' => 'Keterangan paling panjang 5000 karakter.',
            'is_published.boolean' => 'Pilihan tampil di website tidak valid.',
            'qurban_override.boolean' => 'Pilihan qurban tidak valid.',
            'initial_weight_kg.numeric' => 'Berat harus berupa angka.',
            'initial_weight_kg.min' => 'Berat paling sedikit 1 kg.',
            'initial_weight_kg.max' => $species
                ? sprintf('Berat %s paling banyak %d kg.', mb_strtolower($species->label()), $species->maxWeightKg())
                : 'Berat terlalu besar.',
            'details.array' => 'Data ciri khusus tidak valid.',
            'details.body_condition_score.integer' => 'Skor kondisi tubuh antara 1 sampai 5.',
            'details.body_condition_score.between' => 'Skor kondisi tubuh antara 1 sampai 5.',
            'details.ear_type.enum' => 'Pilih bentuk telinga dari daftar.',
            'details.is_nose_roped.boolean' => 'Pilihan tali hidung tidak valid.',
            'details.is_lactating.boolean' => 'Pilihan menyusui tidak valid.',
        ];
    }
}
