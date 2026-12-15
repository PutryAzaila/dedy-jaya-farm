<?php

namespace App\Http\Controllers\Web\Search;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\Search\SearchResultCollection;
use App\Services\Search\AnimalSearchService;
use App\Services\SettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SearchPageController extends Controller
{
    /**
     * GET /cari?q= — Blade shell with the first page of results rendered on the server.
     */
    public function __invoke(Request $request, AnimalSearchService $search, SettingsService $settings): View
    {
        $query = $request->query('q');
        $query = is_string($query) ? Str::limit(trim($query), 200, '') : '';
        $page = $request->query('page');
        $page = is_string($page) && ctype_digit($page) ? max(1, min(1000, (int) $page)) : 1;
        $result = $search->search($query, $page);
        $collection = new SearchResultCollection($result);
        $farmName = $settings->farmName();

        return view('pages.public.search', [
            'query' => $query,
            'result' => $result,
            'cards' => $collection->resolve($request),
            'nextApiUrl' => $result->animals->hasMorePages()
                ? route('api.v1.search', array_filter(['q' => $query, 'page' => $result->animals->currentPage() + 1]))
                : null,
            'nextPageUrl' => $result->animals->hasMorePages()
                ? route('search', array_filter(['q' => $query, 'page' => $result->animals->currentPage() + 1]))
                : null,
            'explanation' => $collection->explanation(),
            'whatsapp' => $settings->whatsapp(),
            'farmName' => $farmName,
            'seo' => [
                'title' => ($query !== '' ? 'Cari "'.Str::limit($query, 60).'"' : 'Cari sapi & kambing').' - '.$farmName,
                'description' => 'Cari sapi dan kambing di '.$farmName.' dengan kata sehari-hari, misalnya "kambing PE jantan" atau "sapi qurban di bawah 25 juta".',
                'canonical' => route('search'),
                'robots' => $query !== '' ? 'noindex, follow' : null,
                'site_name' => $farmName,
            ],
        ]);
    }
}
