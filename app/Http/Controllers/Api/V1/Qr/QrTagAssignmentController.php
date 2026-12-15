<?php

namespace App\Http\Controllers\Api\V1\Qr;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Qr\AssignQrTagRequest;
use App\Http\Resources\V1\Qr\QrTagResource;
use App\Models\QrTag;
use App\Services\Qr\QrTagService;
use Illuminate\Support\Facades\Gate;

class QrTagAssignmentController extends ApiController
{
    public function __construct(private readonly QrTagService $qrTags) {}

    public function store(AssignQrTagRequest $request, QrTag $qrTag): QrTagResource
    {
        $result = $this->qrTags->assign(
            $qrTag,
            $this->qrTags->findAnimal($request->integer('animal_id')),
            $request->user()?->id,
            $request->boolean('move'),
        );

        $name = $result->animal->display_name;
        $message = match (true) {
            ! $result->changed => "QR {$result->tag->code} memang sudah terpasang di {$name}.",
            $result->movedFrom !== null => "QR {$result->tag->code} sudah dipindah ke {$name}.",
            default => "QR {$result->tag->code} sudah dipasang ke {$name}.",
        };

        if ($result->releasedTagCode !== null) {
            $message .= " QR lama {$result->releasedTagCode} sudah dilepas.";
        }

        return (new QrTagResource($this->qrTags->forDisplay($result->tag->fresh())))
            ->additional(['message' => $message, 'released_code' => $result->releasedTagCode]);
    }

    public function destroy(QrTag $qrTag): QrTagResource
    {
        Gate::authorize('release', $qrTag);

        $animal = $this->qrTags->release($qrTag);

        return (new QrTagResource($this->qrTags->forDisplay($qrTag->fresh())))
            ->additional(['message' => "QR {$qrTag->code} sudah dilepas dari {$animal->display_name}. QR ini bisa dipakai lagi."]);
    }
}
