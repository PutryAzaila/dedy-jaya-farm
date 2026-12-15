<?php

namespace App\Data\Search;

use App\Enums\Species;

/**
 * A breed as the search parser sees it (no Eloquent): id, display name, species and lowercase aliases.
 */
final readonly class SearchBreed
{
    /**
     * @param  list<string>  $aliases
     */
    public function __construct(
        public int $id,
        public string $name,
        public Species $species,
        public array $aliases = [],
    ) {}
}
