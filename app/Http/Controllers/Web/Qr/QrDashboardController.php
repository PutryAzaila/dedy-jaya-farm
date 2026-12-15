<?php

namespace App\Http\Controllers\Web\Qr;

use App\Enums\QrLabelSize;
use App\Http\Controllers\Controller;
use App\Models\QrTag;
use App\Services\Qr\QrCodeService;
use App\Services\Qr\QrTagBulkService;
use App\Services\Qr\QrTagService;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Dashboard QR pages. The list page is a shell (data via /api/v1/qr-tags); the print page
 * renders the labels on the server so the browser can print them reliably.
 */
class QrDashboardController extends Controller
{
    private const int MAX_PRINT_LABELS = 200;

    public function index(): View
    {
        Gate::authorize('viewAny', QrTag::class);

        return view('pages.dashboard.qr.index');
    }

    /**
     * ?ids[]= prints the given tags; ?ternak[]= (from the Ternak list) prints the tags attached to those animals.
     */
    public function print(Request $request, QrTagService $qrTags, QrTagBulkService $bulk, QrCodeService $qr, SettingsService $settings): View
    {
        Gate::authorize('print', QrTag::class);

        $requestedSize = $request->query('ukuran');
        $size = (is_string($requestedSize) ? QrLabelSize::tryFrom($requestedSize) : null) ?? QrLabelSize::Small;
        $ids = $this->requestedIds($request, 'ids');
        $animalIds = $ids === null ? $this->requestedIds($request, 'ternak') : null;
        $animalsWithoutTag = 0;

        if ($animalIds !== null) {
            ['tag_ids' => $ids, 'animals_without_tag' => $animalsWithoutTag] = $bulk->printSelectionForAnimals($animalIds);
        }

        $labels = $qrTags->printableTags($ids)
            ->take(self::MAX_PRINT_LABELS)
            ->map(function (QrTag $tag) use ($qr): array {
                $animal = $tag->openAssignment?->animal;
                $url = $qr->urlFor($tag->code);

                return [
                    'id' => $tag->id,
                    'code' => $tag->code,
                    'svg' => $qr->svg($url),
                    'display_url' => $qr->displayUrlFor($tag->code),
                    'animal_name' => $animal?->display_name,
                    'tag_number' => $animal?->tag_number,
                    'species' => $animal?->species->label(),
                    'breed' => $animal?->breed?->name,
                ];
            });

        $skipped = $this->requestedSkip($request, $size);

        return view('pages.dashboard.qr.print', [
            'labels' => $labels,
            'skipped' => $skipped,
            'sheets' => collect(array_fill(0, $skipped, null))->concat($labels)->chunk($size->perSheet()),
            'size' => $size,
            'sizes' => QrLabelSize::cases(),
            'selectedIds' => $ids ?? [],
            'fromAnimals' => $animalIds !== null,
            'animalsWithoutTag' => $animalsWithoutTag,
            'farmName' => $settings->farmName(),
        ]);
    }

    /**
     * Number of already-used sticker slots to leave blank at the start of the first sheet.
     */
    private function requestedSkip(Request $request, QrLabelSize $size): int
    {
        $skip = $request->query('lewati');

        if (! is_string($skip) || ! ctype_digit($skip)) {
            return 0;
        }

        return (int) $skip < $size->perSheet() ? (int) $skip : 0;
    }

    /**
     * @return list<int>|null null = no selection (print every attached tag)
     */
    private function requestedIds(Request $request, string $parameter): ?array
    {
        $ids = $request->query($parameter);

        if (! is_array($ids) || $ids === []) {
            return null;
        }

        $ids = array_filter($ids, fn (mixed $id): bool => is_string($id) && ctype_digit($id));

        return array_slice(array_values(array_unique(array_filter(
            array_map(fn (string $id): int => (int) $id, $ids),
            fn (int $id): bool => $id > 0,
        ))), 0, self::MAX_PRINT_LABELS);
    }
}
