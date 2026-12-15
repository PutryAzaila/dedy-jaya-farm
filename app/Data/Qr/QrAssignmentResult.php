<?php

namespace App\Data\Qr;

use App\Models\Animal;
use App\Models\QrTag;

/**
 * Outcome of attaching a tag to an animal.
 *
 * $movedFrom: the active animal the tag was taken from (confirmed move), if any.
 * $releasedTagCode: the code of the animal's previous tag that was released (one tag per animal).
 */
final readonly class QrAssignmentResult
{
    public function __construct(
        public QrTag $tag,
        public Animal $animal,
        public bool $changed = true,
        public ?Animal $movedFrom = null,
        public ?string $releasedTagCode = null,
    ) {}
}
