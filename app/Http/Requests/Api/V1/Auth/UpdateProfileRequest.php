<?php

namespace App\Http\Requests\Api\V1\Auth;

use App\Enums\PermissionKey;
use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(PermissionKey::ProfileUpdate->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->user()->getKey())],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[\d\s+\-().]+$/'],
            'current_password' => [Rule::requiredIf(fn (): bool => $this->changesEmail()), 'nullable', 'string', 'current_password:web'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'phone.regex' => 'Nomor HP hanya boleh berisi angka.',
            'current_password.required' => 'Masukkan kata sandi sekarang untuk mengganti email.',
            'current_password.current_password' => 'Kata sandi salah.',
        ];
    }

    /**
     * Changing the login email needs the current password, so a borrowed or stolen
     * session cannot quietly move the account to another email address.
     */
    public function changesEmail(): bool
    {
        return is_string($this->input('email')) && $this->input('email') !== $this->user()->email;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }
}
