<?php

namespace App\Http\Resources\V1\Dashboard;

use App\Models\HealthRecord;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An open scheduled health task on the dashboard (cost is never included).
 *
 * @mixin HealthRecord
 */
class HealthTaskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->task_status;
        $daysLate = (int) $this->scheduled_for->copy()->startOfDay()->diffInDays(now()->startOfDay(), false);

        return [
            'id' => $this->id,
            'title' => $this->title,
            'category' => ['value' => $this->category->value, 'label' => $this->category->label()],
            'scheduled_for' => $this->scheduled_for->toDateString(),
            'days_late' => max(0, $daysLate),
            'days_until' => max(0, -$daysLate),
            'status' => ['value' => $status->value, 'label' => $status->label(), 'tone' => $status->color()],
            'product_or_dose' => $this->product_or_dose,
            'animal' => new DashboardAnimalResource($this->animal),
        ];
    }
}
