<?php

namespace App\Http\Controllers\Web\Records;

use App\Enums\HealthCategory;
use App\Http\Controllers\Controller;
use App\Models\HealthRecord;
use App\Models\WeightRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Blade shells of the records module; all data is loaded from /api/v1 by the page modules.
 */
class RecordPageController extends Controller
{
    public function healthOverview(): View
    {
        Gate::authorize('viewAny', HealthRecord::class);

        return view('pages.dashboard.records.health-overview');
    }

    public function weigh(Request $request): View
    {
        Gate::authorize('create', WeightRecord::class);

        return view('pages.dashboard.records.weigh', [
            'config' => ['preselectId' => $this->preselectId($request)],
        ]);
    }

    public function health(Request $request): View
    {
        Gate::authorize('create', HealthRecord::class);

        return view('pages.dashboard.records.health', [
            'config' => [
                'preselectId' => $this->preselectId($request),
                'mode' => $request->boolean('jadwal') ? 'scheduled' : 'done',
                'categories' => collect(HealthCategory::cases())
                    ->map(fn (HealthCategory $category): array => ['value' => $category->value, 'label' => $category->label()])
                    ->all(),
            ],
        ]);
    }

    /**
     * Animal id from ?ternak= (ignored unless a positive integer).
     */
    private function preselectId(Request $request): ?int
    {
        $value = $request->query('ternak');

        return is_string($value) && ctype_digit($value) && (int) $value > 0 ? (int) $value : null;
    }
}
