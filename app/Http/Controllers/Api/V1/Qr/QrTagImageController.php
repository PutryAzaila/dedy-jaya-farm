<?php

namespace App\Http\Controllers\Api\V1\Qr;

use App\Http\Controllers\Api\ApiController;
use App\Models\QrTag;
use App\Services\Qr\QrCodeService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * QR images on the fly (cached by encoded URL). ?download=1 sends them as a file "QR-{code}.ext".
 */
class QrTagImageController extends ApiController
{
    public function __construct(private readonly QrCodeService $qr) {}

    public function svg(Request $request, QrTag $qrTag): Response
    {
        Gate::authorize('viewImage', $qrTag);

        return $this->image($request, $qrTag, $this->qr->svg($this->qr->urlFor($qrTag->code)), 'image/svg+xml', 'svg');
    }

    public function png(Request $request, QrTag $qrTag): Response
    {
        Gate::authorize('viewImage', $qrTag);

        return $this->image($request, $qrTag, $this->qr->png($this->qr->urlFor($qrTag->code)), 'image/png', 'png');
    }

    private function image(Request $request, QrTag $tag, string $content, string $mimeType, string $extension): Response
    {
        $headers = [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($request->boolean('download')) {
            $headers['Content-Disposition'] = "attachment; filename=\"QR-{$tag->code}.{$extension}\"";
        }

        return response($content, 200, $headers);
    }
}
