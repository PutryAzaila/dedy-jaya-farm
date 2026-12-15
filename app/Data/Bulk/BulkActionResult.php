<?php

namespace App\Data\Bulk;

/**
 * Outcome of a bulk action: the items that were changed and the items that were left alone,
 * each with a readable label (and for skipped items the reason), in the order they were sent.
 */
final readonly class BulkActionResult
{
    /**
     * @param  list<array{id: int, label: string}>  $processed
     * @param  list<array{id: int, label: string, reason: string}>  $skipped
     */
    public function __construct(
        public array $processed,
        public array $skipped,
    ) {}

    public function processedCount(): int
    {
        return count($this->processed);
    }

    public function skippedCount(): int
    {
        return count($this->skipped);
    }

    /**
     * "5 ternak dipindahkan ke Sampah." when everything worked, otherwise "5 berhasil, 2 dilewati."
     */
    public function summary(string $whenAllProcessed): string
    {
        if ($this->skipped === []) {
            return $whenAllProcessed;
        }

        return "{$this->processedCount()} berhasil, {$this->skippedCount()} dilewati.";
    }
}
