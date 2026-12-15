<?php

namespace App\Http\Controllers\Web\Public;

use App\Data\Search\SearchFilters;
use App\Enums\CatalogSort;
use App\Enums\Gender;
use App\Enums\Species;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\Search\SearchResultCollection;
use App\Services\Public\PublicCatalogService;
use App\Services\Search\AnimalSearchService;
use App\Services\Seo\SeoService;
use App\Services\SettingsService;
use App\Support\CatalogUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * /sapi and /kambing: the species catalog with the smart search toolbar. The first page is
 * rendered on the server by the same search engine as GET /api/v1/search (crawlers, WhatsApp
 * previews, no-JS); typing, filters and "Muat lagi" then run through that API.
 */
class CatalogController extends Controller
{
    public function __invoke(
        Request $request,
        string $species,
        AnimalSearchService $search,
        PublicCatalogService $catalog,
        SeoService $seo,
        SettingsService $settings,
    ): View {
        $species = Species::fromUrlPrefix($species) ?? abort(404);
        $query = $request->query('q');
        $query = is_string($query) ? Str::limit(trim($query), 200, '') : '';
        $page = $request->query('page');
        $page = is_string($page) && ctype_digit($page) ? max(1, min(1000, (int) $page)) : 1;
        $filters = SearchFilters::fromQuery($request->query(), $species);

        $result = $search->search($query, $page, filters: $filters);
        $animals = $result->animals;
        // Built before the resource collection, which swaps the paginator's models for resources.
        $seoData = $seo->catalog($species, $animals, $query !== '' || $filters->isFiltered());
        $collection = new SearchResultCollection($result);
        $farmName = $settings->farmName();
        $noun = strtolower($species->label());

        return view('pages.public.catalog', [
            'species' => $species,
            'query' => $query,
            'filters' => $filters,
            'result' => $result,
            'cards' => $collection->resolve($request),
            'explanation' => $collection->explanation(),
            'nextPageUrl' => $animals->hasMorePages()
                ? CatalogUrl::species($species, $query, $filters->toQuery() + ['page' => $animals->currentPage() + 1])
                : null,
            'breeds' => $catalog->breeds($species)->map(fn ($breed): array => [
                'slug' => $breed->slug,
                'name' => $breed->name,
                'count' => (int) $breed->available_count,
            ])->values()->all(),
            'sorts' => collect(CatalogSort::cases())->map(fn (CatalogSort $sort): array => ['value' => $sort->value, 'label' => $sort->label()])->all(),
            'genders' => collect(Gender::cases())->map(fn (Gender $gender): array => ['value' => $gender->value, 'label' => $gender->label()])->all(),
            'whatsapp' => $settings->whatsapp(),
            'whatsappMessage' => $query !== ''
                ? 'Halo '.$farmName.', saya mencari '.$noun.' "'.Str::limit($query, 80).'". Apakah ada stoknya?'
                : 'Halo '.$farmName.', saya ingin bertanya stok '.$noun.'.',
            'seo' => $seoData,
        ]);
    }
}
