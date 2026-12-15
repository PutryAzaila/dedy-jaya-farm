<?php

namespace App\Http\Controllers\Web\Sales;

use App\Enums\PermissionKey;
use App\Http\Controllers\Controller;
use App\Services\Sales\SalesStatsService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Blade shell of /dashboard/penjualan. Tabs are filtered by permission; data comes from /api/v1.
 */
class SalesPageController extends Controller
{
    private const int MONTH_OPTIONS = 12;

    public function __invoke(Request $request, SalesStatsService $stats): View
    {
        $user = $request->user();
        $canBookings = $user->can(PermissionKey::BookingsManage->value);
        $canSales = $user->can(PermissionKey::SalesManage->value);
        $canCorrect = $user->can(PermissionKey::SalesCorrect->value);

        abort_unless($canBookings || $canSales, 403);

        $tabs = array_filter([
            'permintaan' => $canBookings ? ['label' => 'Permintaan', 'icon' => 'mail', 'count' => $stats->pendingRequestsCount() ?: null] : null,
            'booking' => $canBookings ? ['label' => 'Booking aktif', 'icon' => 'clock', 'count' => $stats->activeBookingsCount() ?: null] : null,
            'terjual' => $canSales ? ['label' => 'Terjual', 'icon' => 'cash'] : null,
            'koreksi' => $canCorrect ? ['label' => 'Koreksi', 'icon' => 'undo'] : null,
        ]);

        return view('dashboard.sales.index', [
            'tabs' => $tabs,
            'monthOptions' => $this->monthOptions(),
            'permissions' => [
                'bookings' => $canBookings,
                'sales' => $canSales,
                'correct' => $canCorrect,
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
