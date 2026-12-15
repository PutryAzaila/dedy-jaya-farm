<?php

namespace App\Http\Requests\Api\V1\Rbac;

use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;

class ResetUserPasswordRequest extends ApiFormRequest
{
    /**
     * UserPolicy::resetPassword (its owner / higher-access message is kept).
     */
    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('resetPassword', $this->route('user'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['password' => 'kata sandi baru'];
    }
}
