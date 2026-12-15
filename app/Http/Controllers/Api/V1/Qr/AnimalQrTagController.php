<?php

namespace App\Http\Controllers\Api\V1\Qr;

use App\Data\Qr\AnimalQrOverview;
use App\Enums\PermissionKey;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\V1\Qr\AnimalQrResource;
use App\Models\Animal;
use App\Services\Qr\QrTagService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The QR tab on the animal detail page: view, "Buat & pasang QR" in one step, release.
 */
class AnimalQrTagController extends ApiController
{
    public function __construct(private readonly QrTagService $qrTags) {}

    public function show(Request $request, Animal $animal): AnimalQrResource
    {
        return new AnimalQrResource($this->overview($request, $animal));
    }

    public function store(Request $request, Animal $animal): JsonResponse
    {
        $tag = $this->qrTags->createAndAssign($animal, $request->user()?->id);

        return (new AnimalQrResource($this->overview($request, $animal->fresh())))
            ->additional(['message' => "QR {$tag->code} sudah dibuat dan dipasang ke {$animal->display_name}. Sekarang cetak labelnya."])
            ->response()
            ->setStatusCode(201);
    }

    public function destroy(Request $request, Animal $animal): AnimalQrResource
    {
        $tag = $this->qrTags->releaseForAnimal($animal);

        if ($tag === null) {
            throw BusinessRuleException::withMessages(['animal_id' => 'Ternak ini belum punya QR.']);
        }

        return (new AnimalQrResource($this->overview($request, $animal)))
            ->additional(['message' => "QR {$tag->code} sudah dilepas dari {$animal->display_name}. QR ini bisa dipakai lagi untuk ternak lain."]);
    }

    private function overview(Request $request, Animal $animal): AnimalQrOverview
    {
        return $this->qrTags->overviewFor($animal, (bool) $request->user()?->can(PermissionKey::QrAssign->value));
    }
}
