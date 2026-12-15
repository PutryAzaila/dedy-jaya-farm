<?php

namespace App\Services\Qr;

use App\Services\SettingsService;
use Endroid\QrCode\Bacon\MatrixFactory;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Cache;

/**
 * Builds the QR URL for a tag code and renders it as SVG/PNG (endroid/qr-code).
 *
 * - The QR encodes the short permanent URL {public_url}/q/{code}.
 * - Error correction M; quiet zone of exactly QUIET_ZONE_MODULES modules on every side.
 * - Images are rendered on the fly and cached by their encoded URL, so changing the
 *   public address in settings automatically produces new images. Nothing is stored on disk.
 */
class QrCodeService
{
    public const int QUIET_ZONE_MODULES = 4;

    /** SVG user units per QR module (the SVG scales freely, this only keeps numbers whole). */
    public const int MODULE_PIXELS = 10;

    /** PNG pixels per QR module (about 1 000 px wide for a typical code; sharp when printed). */
    public const int PNG_MODULE_PIXELS = 24;

    private const int CACHE_SECONDS = 60 * 60 * 24 * 30;

    public function __construct(private readonly SettingsService $settings) {}

    public function urlFor(string $code): string
    {
        return $this->settings->publicUrl().'/q/'.rawurlencode($code);
    }

    /**
     * The same URL without the scheme, short enough to print under the QR.
     */
    public function displayUrlFor(string $code): string
    {
        return (string) preg_replace('#^https?://#i', '', $this->urlFor($code));
    }

    /**
     * Inline-ready SVG markup (no XML declaration) for the given data.
     */
    public function svg(string $data): string
    {
        return Cache::remember($this->cacheKey('svg', $data), self::CACHE_SECONDS, function () use ($data): string {
            $result = (new SvgWriter)->write($this->qrCode($data, self::MODULE_PIXELS), options: [
                SvgWriter::WRITER_OPTION_EXCLUDE_XML_DECLARATION => true,
            ]);

            return trim($result->getString());
        });
    }

    /**
     * PNG bytes for the given data.
     */
    public function png(string $data): string
    {
        $encoded = Cache::remember($this->cacheKey('png', $data), self::CACHE_SECONDS, function () use ($data): string {
            return base64_encode((new PngWriter)->write($this->qrCode($data, self::PNG_MODULE_PIXELS))->getString());
        });

        return (string) base64_decode($encoded, true);
    }

    /**
     * Sized so every module is exactly $modulePixels wide and the margin is QUIET_ZONE_MODULES modules.
     */
    private function qrCode(string $data, int $modulePixels): QrCode
    {
        $probe = new QrCode(data: $data, errorCorrectionLevel: ErrorCorrectionLevel::Medium);
        $blockCount = (new MatrixFactory)->create($probe)->getBlockCount();

        return new QrCode(
            data: $data,
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: $blockCount * $modulePixels,
            margin: self::QUIET_ZONE_MODULES * $modulePixels,
            roundBlockSizeMode: RoundBlockSizeMode::None,
        );
    }

    private function cacheKey(string $format, string $data): string
    {
        return 'qr-image:v1:'.$format.':'.hash('sha256', $data);
    }
}
