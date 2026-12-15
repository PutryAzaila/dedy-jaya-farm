<?php

namespace App\Http\Controllers\Web\Setup;

use App\Http\Controllers\Controller;
use App\Services\Setup\SetupService;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Setup wizard shell. Locked (404) once the farm has been set up.
 */
class SetupPageController extends Controller
{
    public function __invoke(SetupService $setup): View
    {
        abort_if($setup->isComplete(), Response::HTTP_NOT_FOUND);

        return view('pages.setup.wizard', ['defaults' => $setup->defaults()]);
    }
}
