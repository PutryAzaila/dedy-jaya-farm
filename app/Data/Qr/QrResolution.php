<?php

namespace App\Data\Qr;

use App\Models\Animal;
use App\Models\QrTag;

/**
 * Outcome of scanning /q/{code}: the tag, and the animal page to open when the tag
 * hangs on a publicly visible animal (null means "Tag sedang disiapkan").
 */
final readonly class QrResolution
{
    public function __construct(
        public QrTag $tag,
        public ?Animal $animal = null,
        public ?string $redirectUrl = null,
    ) {}

    public function shouldRedirect(): bool
    {
        return $this->redirectUrl !== null;
    }
}
