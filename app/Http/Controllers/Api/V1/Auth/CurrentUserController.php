<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Auth\UpdatePasswordRequest;
use App\Http\Requests\Api\V1\Auth\UpdateProfileRequest;
use App\Http\Resources\V1\Auth\CurrentUserResource;
use App\Services\Auth\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The signed-in user: who am I, edit my profile, change my password.
 */
class CurrentUserController extends ApiController
{
    public function __construct(private readonly AuthService $auth) {}

    public function show(Request $request): CurrentUserResource
    {
        return CurrentUserResource::make($request->user());
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->auth->updateProfile($request->user(), $request->validated());

        return CurrentUserResource::make($user)->additional(['message' => 'Profil Anda sudah disimpan.'])->response();
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $this->auth->changePassword(
            $request->user(),
            $request->validated('password'),
            $request->hasSession() ? $request->session()->getId() : null,
        );

        return $this->message('Kata sandi Anda sudah diganti.');
    }
}
