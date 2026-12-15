<?php

namespace App\Http\Controllers\Api\V1\Animals;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Animals\PublishAnimalRequest;
use App\Http\Requests\Api\V1\Animals\QurbanOverrideRequest;
use App\Http\Resources\V1\Admin\AnimalResource;
use App\Models\Animal;
use App\Services\Animals\AnimalService;

/**
 * Quick toggles on the detail page: show on website, qurban eligibility override.
 */
class AnimalVisibilityController extends ApiController
{
    public function __construct(private readonly AnimalService $animals) {}

    public function publish(PublishAnimalRequest $request, Animal $animal): AnimalResource
    {
        $animal = $this->animals->setPublished($animal, $request->boolean('is_published'));

        return AnimalResource::make($animal)->additional(['message' => $animal->is_published
            ? "{$animal->display_name} sekarang tampil di website."
            : "{$animal->display_name} disembunyikan dari website."]);
    }

    public function qurban(QurbanOverrideRequest $request, Animal $animal): AnimalResource
    {
        $animal = $this->animals->setQurbanOverride($animal, $request->override());

        return AnimalResource::make($animal)->additional(['message' => match ($animal->qurban_override) {
            true => "{$animal->display_name} ditandai layak qurban.",
            false => "{$animal->display_name} ditandai tidak untuk qurban.",
            null => "Status qurban {$animal->display_name} kembali otomatis sesuai umur.",
        }]);
    }
}
