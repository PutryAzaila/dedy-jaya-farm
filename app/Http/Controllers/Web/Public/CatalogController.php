<?php

namespace App\Http\Controllers\Web\Public;

use App\Data\CatalogFilters;
use App\Enums\CatalogSort;
use App\Enums\Gender;
use App\Enums\Species;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\Public\PublicAnimalCardResource;
use App\Models\Animal;
use App\Services\Public\PublicCatalogService;
use App\Services\Seo\SeoService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * /katalog, /sapi and /kambing: first page rendered on the server (crawlers, WhatsApp
 * previews, no-JS), filters and "Muat lagi" hydrate through the public API.
 */
class CatalogController extends Controller
{
    public function __construct(
        private readonly PublicCatalogService $catalog,
        private readonly SeoService $seo,
    ) {}

    public function index(Request $request): View
    {
        return $this->render($request, null);
    }

    public function species(Request $request, string $species): View
    {
        return $this->render($request, Species::fromUrlPrefix($species) ?? abort(404));
    }

    private function render(Request $request, ?Species $species): View
    {
        $query = $request->query();
        unset($query['status']);
        $filters = CatalogFilters::fromQuery($query, $species);
        $page = $this->catalog->catalog($filters, url($species === null ? '/katalog' : '/'.$species->urlPrefix()));

        return view('pages.public.catalog', [
            'species' => $species,
            'filters' => $filters,
            'results' => $page,
            'cards' => collect($page->items())->map(fn (Animal $animal): array => (new PublicAnimalCardResource($animal))->resolve($request))->all(),
            'breeds' => $this->catalog->breeds($species)->map(fn ($breed): array => [
                'slug' => $breed->slug,
                'name' => $breed->name,
                'species' => $breed->species->value,
                'count' => (int) $breed->available_count,
            ])->values()->all(),
            'sorts' => collect(CatalogSort::cases())->map(fn (CatalogSort $sort): array => ['value' => $sort->value, 'label' => $sort->label()])->all(),
            'genders' => collect(Gender::cases())->map(fn (Gender $gender): array => ['value' => $gender->value, 'label' => $gender->label()])->all(),
            'seo' => $this->seo->catalog($species, $page, $filters),
        ]);
    }
}
