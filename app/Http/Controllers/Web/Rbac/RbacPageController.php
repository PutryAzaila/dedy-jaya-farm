<?php

namespace App\Http\Controllers\Web\Rbac;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/**
 * Blade shells of the users and roles pages. Data is loaded by the page modules from /api/v1.
 */
class RbacPageController extends Controller
{
    public function users(): View
    {
        Gate::authorize('viewAny', User::class);

        return view('pages.dashboard.rbac.users');
    }

    public function roles(): View
    {
        Gate::authorize('viewAny', Role::class);

        return view('pages.dashboard.rbac.roles');
    }
}
