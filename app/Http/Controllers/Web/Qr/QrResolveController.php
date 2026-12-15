<?php

namespace App\Http\Controllers\Web\Qr;

use App\Http\Controllers\Controller;
use App\Services\Qr\QrResolveService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * /q/{code}: the URL printed in every QR label.
 *
 * Attached to a visible animal → 302 to its public page with ?via=qr (the page shows a
 * "Dipindai dari QR" banner; its canonical URL drops the flag). Free tag → friendly
 * noindex "Tag sedang disiapkan" page. Unknown code → 404 "QR tidak dikenali".
 */
class QrResolveController extends Controller
{
    public function __invoke(Request $request, string $code, QrResolveService $resolver, SettingsService $settings): RedirectResponse|View
    {
        $resolution = $resolver->resolve($code, (string) $request->ip(), $request->userAgent());

        abort_if($resolution === null, 404);

        if ($resolution->shouldRedirect()) {
            return redirect()->away((string) $resolution->redirectUrl, 302);
        }

        return view('pages.public.qr-unassigned', [
            'code' => $resolution->tag->code,
            'farmName' => $settings->farmName(),
            'whatsapp' => $settings->whatsapp(),
        ]);
    }
}
