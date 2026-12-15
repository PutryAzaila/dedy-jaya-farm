<?php

namespace App\Http\Controllers\Web\Dashboard;

use App\Enums\PermissionKey;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/**
 * Blade shells of the dashboard pages without a model (home, profile, reports, settings).
 * Data is loaded by the page modules from /api/v1.
 */
class DashboardPageController extends Controller
{
    public function home(): View
    {
        Gate::authorize(PermissionKey::HomeView->value);

        return view('pages.dashboard.home');
    }

    public function profile(): View
    {
        Gate::authorize(PermissionKey::ProfileView->value);

        return view('pages.dashboard.profile');
    }

    public function reports(): View
    {
        Gate::authorize(PermissionKey::ReportsView->value);

        return view('pages.dashboard.reports');
    }

    public function settings(): View
    {
        Gate::authorize(PermissionKey::SettingsView->value);

        return view('pages.dashboard.settings.index');
    }
}
