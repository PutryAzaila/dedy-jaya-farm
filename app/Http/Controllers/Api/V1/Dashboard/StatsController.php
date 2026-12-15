<?php

namespace App\Http\Controllers\Api\V1\Dashboard;

use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\V1\Dashboard\StatsResource;
use App\Services\Dashboard\StatsService;
use Illuminate\Http\Request;

class StatsController extends ApiController
{
    public function __invoke(Request $request, StatsService $stats): StatsResource
    {
        return new StatsResource($stats->overview($request->user()));
    }
}
