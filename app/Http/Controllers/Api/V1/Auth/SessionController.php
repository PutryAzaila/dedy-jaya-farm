<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Resources\V1\Auth\CurrentUserResource;
use App\Services\Auth\AuthService;
use App\Support\LoginThrottle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Session login/logout for the dashboard SPA (Sanctum stateful cookie auth).
 */
class SessionController extends ApiController
{
    public function __construct(private readonly AuthService $auth) {}

    public function store(LoginRequest $request): JsonResponse
    {
        $user = $this->auth->login($request->validated('email'), $request->validated('password'), $request->boolean('remember'));
        LoginThrottle::clearAccount($request);

        $intended = null;
        $welcome = __('auth.welcome', ['name' => $user->name]);

        if ($request->hasSession()) {
            $request->session()->regenerate();
            $intended = $request->session()->pull('url.intended');
            $request->session()->flash('status', $welcome);
        }

        return CurrentUserResource::make($user)->additional([
            'message' => $welcome,
            'redirect' => $this->auth->redirectTarget($request->validated('redirect'), $intended),
        ])->response();
    }

    public function destroy(Request $request): JsonResponse
    {
        $this->auth->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $this->message('Anda sudah keluar.');
    }
}
