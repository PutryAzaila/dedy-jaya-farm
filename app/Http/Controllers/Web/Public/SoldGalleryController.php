<?php

namespace App\Http\Controllers\Web\Public;

use App\Data\CatalogFilters;
use App\Enums\AnimalStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\Public\PublicAnimalCardResource;
use App\Models\Animal;
use App\Services\Public\PublicCatalogService;
use App\Services\Seo\SeoService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SoldGalleryController extends Controller
{
    public function __invoke(Request $request, PublicCatalogService $catalog, SeoService $seo): View
    {
        $page = $catalog->catalog(new CatalogFilters(status: AnimalStatus::Sold), url('/terjual'));

        return view('pages.public.sold', [
            'results' => $page,
            'cards' => collect($page->items())->map(fn (Animal $animal): array => (new PublicAnimalCardResource($animal))->resolve($request))->all(),
            'seo' => $seo->sold($page),
        ]);
    }
}
