<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Base class for /api/v1 controllers. JSON conventions:
 *
 * - Success bodies are API Resources and keep Laravel's default `data` wrapping
 *   (`{"data": {...}}`, paginated collections add `links` and `meta`). This keeps
 *   single and paginated responses uniform for the frontend client.
 * - Errors use Laravel's envelope: `{"message": "..."}`; validation and business
 *   rule failures (App\Exceptions\BusinessRuleException) answer 422 with
 *   `{"message": "...", "errors": {"field": ["..."]}}`. Setup guard answers 409
 *   `{"message": "...", "setup_required": true}`.
 * - Controllers stay thin: FormRequest validates, a Service performs the change,
 *   Repositories query, a Resource shapes the output.
 */
abstract class ApiController extends Controller
{
    /**
     * Plain confirmation message (e.g. after an action without a resource body).
     */
    protected function message(string $message, int $status = Response::HTTP_OK): JsonResponse
    {
        return response()->json(['message' => $message], $status);
    }

    protected function noContent(): Response
    {
        return response()->noContent();
    }
}
