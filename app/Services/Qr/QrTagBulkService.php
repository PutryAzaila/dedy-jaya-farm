<?php

namespace App\Services\Qr;

use App\Data\Bulk\BulkActionResult;
use App\Models\QrTag;
use App\Repositories\Contracts\QrTagRepository;
use App\Services\Bulk\BulkActionRunner;

/**
 * Bulk actions of the QR page. Each tag goes through the single-item QrTagService rule
 * (only never-attached, never-scanned tags may be deleted); the others are skipped.
 */
class QrTagBulkService
{
    public function __construct(
        private readonly QrTagService $qrTags,
        private readonly QrTagRepository $tags,
        private readonly BulkActionRunner $runner,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function delete(array $ids): BulkActionResult
    {
        return $this->runner->run(
            $ids,
            $this->tags->findManyForBulk($ids),
            fn (QrTag $tag): string => "QR {$tag->code}",
            function (QrTag $tag): ?string {
                $this->qrTags->delete($tag);

                return null;
            },
            'QR ini sudah tidak ada. Muat ulang halaman.',
        );
    }

    /**
     * Tags to print for the animals picked on the Ternak list.
     *
     * @param  list<int>  $animalIds
     * @return array{tag_ids: list<int>, animals_without_tag: int}
     */
    public function printSelectionForAnimals(array $animalIds): array
    {
        $tagIds = $this->tags->openTagIdsForAnimals($animalIds);

        return [
            'tag_ids' => array_values($tagIds),
            'animals_without_tag' => count($animalIds) - count($tagIds),
        ];
    }
}
