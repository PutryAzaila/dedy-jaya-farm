<?php

namespace App\Http\Controllers\Api\V1\Dashboard;

use App\Enums\PermissionKey;
use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\V1\Dashboard\TodayResource;
use App\Services\Dashboard\TodayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TodayController extends ApiController
{
    public function __invoke(Request $request, TodayService $today): TodayResource
    {
        Gate::authorize(PermissionKey::HomeView->value);

        return new TodayResource($today->overview($request->user()));
    }
}
