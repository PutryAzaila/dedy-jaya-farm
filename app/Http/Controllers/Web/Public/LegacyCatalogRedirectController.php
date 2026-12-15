<?php

namespace App\Http\Controllers\Web\Public;

use App\Enums\Species;
use App\Http\Controllers\Controller;
use App\Services\Search\AnimalSearchService;
use App\Support\CatalogUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The old /katalog and /cari pages: both now live on the species catalogs /sapi and /kambing.
 */
class LegacyCatalogRedirectController extends Controller
{
    /**
     * /katalog?species=goat → /kambing, anything else → /sapi (other filters are kept).
     */
    public function catalog(Request $request): RedirectResponse
    {
        $query = array_filter($request->query(), fn (mixed $value): bool => is_string($value) && $value !== '');
        $species = Species::tryFrom((string) ($query['species'] ?? '')) ?? Species::fromUrlPrefix((string) ($query['species'] ?? ''));
        unset($query['species']);

        return redirect()->to(CatalogUrl::species($species ?? Species::Cow, '', $query), 301);
    }

    /**
     * /cari?q=… → the species named (or implied by a breed) in the words, permanently. When the
     * words name no species, the page with more matches is chosen temporarily (stock changes).
     */
    public function search(Request $request, AnimalSearchService $search): RedirectResponse
    {
        $query = $request->query('q');
        $query = is_string($query) ? Str::limit(trim($query), 200, '') : '';

        if ($query === '') {
            return redirect()->to(CatalogUrl::species(Species::Cow), 301);
        }

        $species = $search->detectSpecies($query);

        if ($species !== null) {
            return redirect()->to(CatalogUrl::species($species, $query), 301);
        }

        $counts = $search->speciesCounts($query);
        $best = ($counts[Species::Goat->value] ?? 0) > ($counts[Species::Cow->value] ?? 0) ? Species::Goat : Species::Cow;

        return redirect()->to(CatalogUrl::species($best, $query), 302);
    }
}
