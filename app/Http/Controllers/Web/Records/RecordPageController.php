<?php

namespace App\Http\Controllers\Web\Records;

use App\Enums\HealthCategory;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Blade shells of the records module; all data is loaded from /api/v1 by the page modules.
 */
class RecordPageController extends Controller
{
    public function healthOverview(): View
    {
        return view('pages.dashboard.records.health-overview');
    }

    public function weigh(Request $request): View
    {
        return view('pages.dashboard.records.weigh', [
            'config' => ['preselectId' => $this->preselectId($request)],
        ]);
    }

    public function health(Request $request): View
    {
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
