<?php

namespace App\Http\Resources\V1\Dashboard;

use App\Models\Animal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * GET /api/v1/dashboard/today. Sections the user may not act on are null.
 *
 * @property array<string, mixed> $resource
 */
class TodayResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = $this->resource;
        $health = $data['health_tasks'];
        $notWeighed = $data['not_weighed'];
        $expiring = $data['expiring_bookings'];
        $requests = $data['booking_requests'];

        return [
            'greeting' => $data['greeting'],
            'date_label' => $data['date_label'],
            'today' => $data['today'],
            'task_count' => $data['task_count'],
            'health_tasks' => $health === null ? null : [
                'counts' => $health['counts'],
                'overdue' => HealthTaskResource::collection($health['overdue']),
                'today' => HealthTaskResource::collection($health['today']),
                'this_week' => HealthTaskResource::collection($health['this_week']),
            ],
            'not_weighed' => $notWeighed === null ? null : [
                'count' => $notWeighed['count'],
                'threshold_days' => $notWeighed['threshold_days'],
                'items' => $notWeighed['items']->map(fn (Animal $animal): array => $this->notWeighedItem($animal, $request))->values(),
            ],
            'expiring_bookings' => $expiring === null ? null : [
                'count' => $expiring['count'],
                'warning_days' => $expiring['warning_days'],
                'items' => ExpiringBookingResource::collection($expiring['items']),
            ],
            'booking_requests' => $requests === null ? null : [
                'pending_count' => $requests['pending_count'],
                'items' => PendingBookingRequestResource::collection($requests['items']),
            ],
            'onboarding' => $data['onboarding'],
        ];
    }

    /**
     * @return array{animal: DashboardAnimalResource, last_weighed_at: ?string, days_since: ?int}
     */
    private function notWeighedItem(Animal $animal, Request $request): array
    {
        $last = $animal->getAttribute('weight_records_max_weighed_at');
        $lastDate = $last === null ? null : Carbon::parse($last)->startOfDay();

        return [
            'animal' => (new DashboardAnimalResource($animal))->resolve($request),
            'last_weighed_at' => $lastDate?->toDateString(),
            'days_since' => $lastDate === null ? null : (int) $lastDate->diffInDays(now()->startOfDay()),
        ];
    }
}
