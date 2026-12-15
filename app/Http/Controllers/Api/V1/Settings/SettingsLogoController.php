<?php

namespace App\Http\Controllers\Api\V1\Settings;

use App\Enums\PermissionKey;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Settings\UploadLogoRequest;
use App\Http\Resources\V1\Settings\SettingsGroupResource;
use App\Services\Settings\SettingsGroupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class SettingsLogoController extends ApiController
{
    public function __construct(private readonly SettingsGroupService $settings) {}

    public function store(UploadLogoRequest $request): JsonResponse
    {
        return (new SettingsGroupResource($this->settings->replaceLogo($request->file('logo'))))
            ->additional(['message' => 'Logo sudah diganti.'])
            ->response()
            ->setStatusCode(200);
    }

    public function destroy(): SettingsGroupResource
    {
        Gate::authorize(PermissionKey::SettingsUpdate->value);

        return (new SettingsGroupResource($this->settings->removeLogo()))
            ->additional(['message' => 'Logo sudah dihapus.']);
    }
}
