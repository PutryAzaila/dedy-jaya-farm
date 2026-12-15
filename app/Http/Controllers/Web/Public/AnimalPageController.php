<?php

namespace App\Http\Controllers\Web\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\Public\PublicAnimalCardResource;
use App\Http\Resources\V1\Public\PublicAnimalResource;
use App\Http\Resources\V1\Public\PublicHealthRecordResource;
use App\Models\Animal;
use App\Services\Public\PublicCatalogService;
use App\Services\Seo\SeoService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public animal profile /sapi/{slug} and /kambing/{slug}. Core content and all SEO are
 * server-rendered; the weight chart and the booking request form hydrate via the API.
 */
class AnimalPageController extends Controller
{
    public function __invoke(
        Request $request,
        string $species,
        string $slug,
        PublicCatalogService $catalog,
        SeoService $seo,
        SettingsService $settings,
    ): View|RedirectResponse {
        $animal = $catalog->findVisible($slug);

        if ($animal->species->urlPrefix() !== $species) {
            return redirect()->to($animal->public_url.($request->getQueryString() ? '?'.$request->getQueryString() : ''), 301);
        }

        $weights = $catalog->weights($animal);
        $health = $catalog->health($animal);

        return view('pages.public.animal', [
            'animal' => $animal,
            'profile' => (new PublicAnimalResource($animal))->resolve($request),
            'weights' => $weights,
            'health' => $health->map(fn ($record): array => (new PublicHealthRecordResource($record))->resolve($request))->all(),
            'similar' => $catalog->similar($animal)->map(fn (Animal $similar): array => (new PublicAnimalCardResource($similar))->resolve($request))->all(),
            'viaQr' => $request->query('via') === 'qr',
            'farmName' => $settings->farmName(),
            'farm' => $settings->all(),
            'soldCount' => (int) ($catalog->stats()['sold'] ?? 0),
            'whatsappMessage' => $catalog->whatsappMessage($animal),
            'seo' => $seo->animal($animal),
        ]);
    }
}
