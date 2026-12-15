<?php

namespace App\Http\Requests\Api\V1\Rbac;

use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Create (POST, password required) or update (PUT, no password) a staff account.
 * is_active / is_owner are intentionally not accepted (unknown fields fail).
 */
class UserRequest extends ApiFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var ?User $target */
        $target = $this->route('user');

        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($target?->getKey())],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[\d\s+\-().]+$/'],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['integer', 'distinct', Rule::exists('roles', 'id')],
        ];

        if ($target === null) {
            $rules['password'] = ['required', 'string', 'confirmed', Password::min(8)];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'phone.regex' => 'Nomor HP hanya boleh berisi angka.',
            'role_ids.required' => 'Pilih minimal satu peran.',
            'role_ids.min' => 'Pilih minimal satu peran.',
            'role_ids.*.exists' => 'Peran yang dipilih tidak ditemukan.',
            'role_ids.*.integer' => 'Peran yang dipilih tidak ditemukan.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }
}
