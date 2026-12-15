<?php

namespace App\Http\Controllers\Web\Sales;

use App\Enums\PermissionKey;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Blade shell of /dashboard/penjualan. Tabs are filtered by permission; data comes from /api/v1.
 */
class SalesPageController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $canBookings = $user->can(PermissionKey::BookingsManage->value);
        $canSales = $user->can(PermissionKey::SalesManage->value);
        $canCorrect = $user->can(PermissionKey::SalesCorrect->value);

        abort_unless($canBookings || $canSales, 403);

        $tabs = array_filter([
            'permintaan' => $canBookings ? ['label' => 'Permintaan', 'icon' => 'mail'] : null,
            'booking' => $canBookings ? ['label' => 'Booking aktif', 'icon' => 'clock'] : null,
            'terjual' => $canSales ? ['label' => 'Terjual', 'icon' => 'cash'] : null,
            'koreksi' => $canCorrect ? ['label' => 'Koreksi', 'icon' => 'undo'] : null,
        ]);

        return view('dashboard.sales.index', [
            'tabs' => $tabs,
            'permissions' => [
                'bookings' => $canBookings,
                'sales' => $canSales,
                'correct' => $canCorrect,
            ],
        ]);
    }
}
