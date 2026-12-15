<?php

namespace App\Http\Controllers\Api\V1\Setup;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Setup\CompleteSetupRequest;
use App\Http\Resources\V1\Auth\CurrentUserResource;
use App\Http\Resources\V1\Setup\SetupStatusResource;
use App\Services\Auth\AuthService;
use App\Services\SettingsService;
use App\Services\Setup\SetupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * First-run setup wizard API. Reachable before setup (allowed by the setup guard);
 * completing it is refused with 404 once setup is done.
 */
class SetupController extends ApiController
{
    public function __construct(private readonly SetupService $setup) {}

    public function show(): SetupStatusResource
    {
        if ($this->setup->isComplete()) {
            return SetupStatusResource::make(['completed' => true]);
        }

        return SetupStatusResource::make(['completed' => false, 'defaults' => $this->setup->defaults()]);
    }

    public function store(CompleteSetupRequest $request, SettingsService $settings): JsonResponse
    {
        abort_if($this->setup->isComplete(), Response::HTTP_NOT_FOUND);

        $owner = $this->setup->complete($request->toData());

        Auth::guard('web')->login($owner);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return CurrentUserResource::make($owner)->additional([
            'message' => 'Selamat! '.$settings->farmName().' sudah siap dipakai.',
            'redirect' => AuthService::HOME_PATH,
        ])->response()->setStatusCode(Response::HTTP_CREATED);
    }
}
