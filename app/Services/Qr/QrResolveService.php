<?php

namespace App\Services\Qr;

use App\Data\Qr\QrResolution;
use App\Models\Animal;
use App\Repositories\Contracts\QrScanRepository;
use App\Repositories\Contracts\QrTagRepository;
use Illuminate\Support\Facades\Cache;

/**
 * Resolves a scanned /q/{code} to the animal page and logs the scan.
 *
 * Scan logging stores only tag, animal and time (no personal data). The same visitor
 * (hashed IP + user agent, kept in cache only) is counted once per DEDUPE_SECONDS, and link
 * preview bots / crawlers are not counted at all.
 */
class QrResolveService
{
    public const int DEDUPE_SECONDS = 600;

    private const string BOT_PATTERN = '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram|discord|skype|curl|wget|python|headless/i';

    public function __construct(
        private readonly QrTagRepository $tags,
        private readonly QrScanRepository $scans,
    ) {}

    /**
     * Null when the code is unknown (404 "QR tidak dikenali").
     */
    public function resolve(string $code, string $visitorKey, ?string $userAgent): ?QrResolution
    {
        $tag = $this->tags->findByCode($code);

        if ($tag === null) {
            return null;
        }

        $holder = $tag->openAssignment?->animal;
        $animal = $holder !== null && $this->isPubliclyVisible($holder) ? $holder : null;

        $this->recordScan($tag->id, $animal?->id, $visitorKey, $userAgent);

        return new QrResolution(
            tag: $tag,
            animal: $animal,
            redirectUrl: $animal === null ? null : $animal->public_url.'?via=qr',
        );
    }

    private function isPubliclyVisible(Animal $animal): bool
    {
        return ! $animal->trashed() && $animal->is_published && $animal->status->isPubliclyAccessible();
    }

    private function recordScan(int $tagId, ?int $animalId, string $visitorKey, ?string $userAgent): void
    {
        if ($userAgent !== null && preg_match(self::BOT_PATTERN, $userAgent) === 1) {
            return;
        }

        $dedupeKey = 'qr-scan:'.hash('sha256', $tagId.'|'.$visitorKey.'|'.$userAgent);

        if (! Cache::add($dedupeKey, true, self::DEDUPE_SECONDS)) {
            return;
        }

        $this->scans->record($tagId, $animalId, now());
    }
}
