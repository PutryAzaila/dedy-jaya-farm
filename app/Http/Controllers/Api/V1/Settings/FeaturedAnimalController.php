<?php

namespace App\Http\Controllers\Api\V1\Settings;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Settings\FeaturedAnimalSearchRequest;
use App\Http\Resources\V1\Dashboard\DashboardAnimalResource;
use App\Services\Settings\SettingsGroupService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FeaturedAnimalController extends ApiController
{
    public function __invoke(FeaturedAnimalSearchRequest $request, SettingsGroupService $settings): AnonymousResourceCollection
    {
        return DashboardAnimalResource::collection($settings->featuredCandidates($request->validated('q')));
    }
}
