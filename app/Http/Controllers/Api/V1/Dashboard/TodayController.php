<?php

namespace App\Http\Controllers\Api\V1\Dashboard;

use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\V1\Dashboard\TodayResource;
use App\Services\Dashboard\TodayService;
use Illuminate\Http\Request;

class TodayController extends ApiController
{
    public function __invoke(Request $request, TodayService $today): TodayResource
    {
        return new TodayResource($today->overview($request->user()));
    }
}
