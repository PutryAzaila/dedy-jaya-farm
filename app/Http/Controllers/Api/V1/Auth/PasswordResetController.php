<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Auth\ForgotPasswordRequest;
use App\Http\Requests\Api\V1\Auth\ResetPasswordRequest;
use App\Services\Auth\AuthService;
use Illuminate\Http\JsonResponse;

/**
 * "Lupa kata sandi": email a reset link, then save the new password with the token.
 */
class PasswordResetController extends ApiController
{
    public function __construct(private readonly AuthService $auth) {}

    public function sendLink(ForgotPasswordRequest $request): JsonResponse
    {
        $this->auth->sendResetLink($request->validated('email'));

        return $this->message(__('passwords.sent'));
    }

    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $this->auth->resetPassword($request->validated());

        return $this->message(__('passwords.reset'));
    }
}
