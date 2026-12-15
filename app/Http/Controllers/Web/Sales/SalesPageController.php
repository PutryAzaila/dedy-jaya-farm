<?php

namespace App\Http\Controllers\Web\Sales;

use App\Enums\PermissionKey;
use App\Http\Controllers\Controller;
use App\Services\Sales\SalesStatsService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Blade shell of /dashboard/penjualan (gate "view-sales-area": one of PermissionKey::salesArea()). Tabs are
 * filtered by their view permission; action buttons by their own permission; data comes from /api/v1.
 */
class SalesPageController extends Controller
{
    private const int MONTH_OPTIONS = 12;

    public function __invoke(Request $request, SalesStatsService $stats): View
    {
        Gate::authorize('view-sales-area');

        $user = $request->user();
        $canRequests = $user->can(PermissionKey::BookingRequestsView->value);
        $canBookings = $user->can(PermissionKey::BookingsView->value);
        $canSales = $user->can(PermissionKey::SalesView->value);
        $canCorrections = $user->can(PermissionKey::SaleCorrectionsView->value);

        $tabs = array_filter([
            'permintaan' => $canRequests ? ['label' => 'Permintaan', 'icon' => 'mail', 'count' => $stats->pendingRequestsCount() ?: null] : null,
            'booking' => $canBookings ? ['label' => 'Booking aktif', 'icon' => 'clock', 'count' => $stats->activeBookingsCount() ?: null] : null,
            'terjual' => $canSales ? ['label' => 'Terjual', 'icon' => 'cash'] : null,
            'koreksi' => $canCorrections ? ['label' => 'Koreksi', 'icon' => 'undo'] : null,
        ]);

        return view('pages.dashboard.sales.index', [
            'tabs' => $tabs,
            'monthOptions' => $this->monthOptions(),
            'permissions' => [
                'requests' => $canRequests,
                'bookings' => $canBookings,
                'sales' => $canSales,
                'corrections' => $canCorrections,
            ],
        ]);
    }

    /**
     * "Semua bulan" plus the last twelve months, e.g. ['2026-12' => 'Desember 2026'].
     *
     * @return array<string, string>
     */
    private function monthOptions(): array
    {
        $options = ['' => 'Semua bulan'];
        $month = CarbonImmutable::now()->startOfMonth();

        for ($i = 0; $i < self::MONTH_OPTIONS; $i++) {
            $options[$month->format('Y-m')] = $month->locale('id')->translatedFormat('F Y');
            $month = $month->subMonth();
        }

        return $options;
    }
}
