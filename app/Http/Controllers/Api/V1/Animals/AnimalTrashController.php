<?php

namespace App\Http\Controllers\Api\V1\Animals;

use App\Enums\PermissionKey;
use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\V1\Admin\AnimalResource;
use App\Models\Animal;
use App\Services\Animals\AnimalService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * "Sampah": soft-deleted animals and restoring them.
 */
class AnimalTrashController extends ApiController
{
    public function __construct(private readonly AnimalService $animals) {}

    public function index(): AnonymousResourceCollection
    {
        Gate::authorize(PermissionKey::AnimalsRestore->value);

        return AnimalResource::collection($this->animals->trash());
    }

    public function restore(Animal $animal): AnimalResource
    {
        Gate::authorize('restore', $animal);

        ['animal' => $animal, 'qr_code' => $qrCode] = $this->animals->restore($animal);

        $message = "{$animal->display_name} sudah dipulihkan dari Sampah.";

        if ($qrCode !== null) {
            $message .= " QR {$qrCode} dipasang kembali.";
        }

        return AnimalResource::make($animal)
            ->additional(['message' => $message, 'qr_code_reattached' => $qrCode]);
    }
}
