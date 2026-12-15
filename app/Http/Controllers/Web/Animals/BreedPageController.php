<?php

namespace App\Http\Controllers\Web\Animals;

use App\Http\Controllers\Controller;
use App\Models\Breed;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/**
 * Blade shell of the dashboard "Ras Ternak" page. Data is loaded by the page module from /api/v1.
 */
class BreedPageController extends Controller
{
    public function __invoke(): View
    {
        Gate::authorize('viewAny', Breed::class);

        return view('pages.dashboard.breeds.index');
    }
}
