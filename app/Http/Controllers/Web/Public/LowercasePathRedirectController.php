<?php

namespace App\Http\Controllers\Web\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Public paths are lowercase only. /Sapi, /KAMBING, /Kontak or /Sapi/{slug} answer with a 301 to
 * the lowercase path (query string kept) so shared or mistyped links keep working and search
 * engines only ever see one URL per page.
 */
class LowercasePathRedirectController extends Controller
{
    /**
     * Case-insensitive public paths: the fixed pages and a species with an optional animal slug.
     */
    public const string PATH_PATTERN = '(?i:sapi|kambing)(?:/[A-Za-z0-9-]+)?|(?i:kontak|terjual|katalog|cari)';

    public function __invoke(Request $request, string $path): RedirectResponse
    {
        $lowercase = strtolower($path);

        abort_if($lowercase === $path, 404);

        $query = $request->getQueryString();

        return redirect()->to('/'.$lowercase.($query !== null && $query !== '' ? '?'.$query : ''), 301);
    }
}
