<?php

namespace App\Http\Controllers\Api\V1\Dashboard;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Dashboard\ReportRequest;
use App\Http\Resources\V1\Dashboard\ReportResource;
use App\Services\Dashboard\ReportService;

class ReportController extends ApiController
{
    public function __invoke(ReportRequest $request, ReportService $reports): ReportResource
    {
        return new ReportResource($reports->forYear($request->year()));
    }
}
