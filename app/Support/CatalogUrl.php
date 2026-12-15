<?php

namespace App\Support;

use App\Enums\Species;

/**
 * URLs of the species catalogs (/sapi, /kambing) with an optional search query and filters.
 * Spaces are encoded as %20 so the same URL is produced by PHP and by the browser's URL API.
 */
final class CatalogUrl
{
    /**
     * @param  array<string, string|int|float|null>  $params
     */
    public static function species(Species $species, string $query = '', array $params = []): string
    {
        $params = array_filter(['q' => trim($query)] + $params, fn (mixed $value): bool => $value !== null && $value !== '');

        return url('/'.$species->urlPrefix()).($params === [] ? '' : '?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986));
    }
}
