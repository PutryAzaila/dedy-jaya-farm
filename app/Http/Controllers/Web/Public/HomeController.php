<?php

namespace App\Http\Controllers\Web\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\Public\PublicAnimalCardResource;
use App\Models\Animal;
use App\Services\Public\PublicCatalogService;
use App\Services\Seo\SeoService;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, PublicCatalogService $catalog, SeoService $seo, SettingsService $settings): View
    {
        $home = $settings->all();

        return view('pages.public.home', [
            'home' => $home,
            'featured' => $home['home_show_featured']
                ? $catalog->featured()->map(fn (Animal $animal): array => (new PublicAnimalCardResource($animal))->resolve($request))->all()
                : [],
            'stats' => $home['home_show_traceability'] ? $catalog->stats() : null,
            'whatsappUrl' => $catalog->whatsappUrl('Halo '.$settings->farmName().', saya ingin bertanya tentang ternak yang tersedia.'),
            'seo' => $seo->home(),
        ]);
    }
}
