<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\V1\Public\PublicSettingsResource;
use App\Services\SettingsService;

class PublicSettingsController extends ApiController
{
    public function __invoke(SettingsService $settings): PublicSettingsResource
    {
        return new PublicSettingsResource($settings->all());
    }
}
