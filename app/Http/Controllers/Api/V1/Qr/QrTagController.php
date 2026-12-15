<?php

namespace App\Http\Controllers\Api\V1\Qr;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Qr\AnimalOptionsRequest;
use App\Http\Requests\Api\V1\Qr\BulkStoreQrTagsRequest;
use App\Http\Requests\Api\V1\Qr\IndexQrTagsRequest;
use App\Http\Requests\Api\V1\Qr\StoreQrTagRequest;
use App\Http\Requests\Api\V1\Qr\UpdateQrTagRequest;
use App\Http\Resources\V1\Qr\QrAnimalResource;
use App\Http\Resources\V1\Qr\QrStatsResource;
use App\Http\Resources\V1\Qr\QrTagResource;
use App\Models\QrTag;
use App\Services\Qr\QrTagService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class QrTagController extends ApiController
{
    public function __construct(private readonly QrTagService $qrTags) {}

    public function index(IndexQrTagsRequest $request): AnonymousResourceCollection
    {
        return QrTagResource::collection($this->qrTags->list($request->filters()));
    }

    public function stats(): QrStatsResource
    {
        Gate::authorize('viewAny', QrTag::class);

        return new QrStatsResource($this->qrTags->stats());
    }

    public function animalOptions(AnimalOptionsRequest $request): AnonymousResourceCollection
    {
        return QrAnimalResource::collection($this->qrTags->animalOptions(
            $request->validated('q'),
            $request->boolean('without_tag'),
        ));
    }

    public function store(StoreQrTagRequest $request): JsonResponse
    {
        $tag = $this->qrTags->create($request->validated('code'), $request->validated('label_note'));

        return (new QrTagResource($this->qrTags->forDisplay($tag)))
            ->additional(['message' => "QR {$tag->code} sudah dibuat."])
            ->response()
            ->setStatusCode(201);
    }

    public function bulkStore(BulkStoreQrTagsRequest $request): JsonResponse
    {
        $tags = $this->qrTags->createMany((int) $request->validated('count'));
        $first = $tags->first()->code;
        $last = $tags->last()->code;
        $range = $tags->count() === 1 ? "{$first}." : "{$first} sampai {$last}.";

        return QrTagResource::collection($tags)
            ->additional(['message' => "{$tags->count()} QR kosong sudah dibuat: {$range}"])
            ->response()
            ->setStatusCode(201);
    }

    public function show(QrTag $qrTag): QrTagResource
    {
        Gate::authorize('view', $qrTag);

        return new QrTagResource($this->qrTags->forDisplay($qrTag));
    }

    public function update(UpdateQrTagRequest $request, QrTag $qrTag): QrTagResource
    {
        $tag = $this->qrTags->updateNote($qrTag, $request->validated('label_note'));

        return (new QrTagResource($this->qrTags->forDisplay($tag)))
            ->additional(['message' => "Catatan QR {$tag->code} sudah disimpan."]);
    }

    public function destroy(QrTag $qrTag): JsonResponse
    {
        Gate::authorize('delete', $qrTag);

        $this->qrTags->delete($qrTag);

        return $this->message("QR {$qrTag->code} sudah dihapus.");
    }
}
