<?php

namespace App\Http\Resources\V1\Admin;

use App\Models\AnimalPhoto;
use App\Services\Media\ImageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Gallery photo. While the image job has not run yet, url fields are null and is_processing is true;
 * is_failed is true when the job gave up (delete the photo and upload it again).
 *
 * @mixin AnimalPhoto
 */
class AnimalPhotoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $images = app(ImageService::class);
        $variants = $this->variants;
        $failed = $variants === null && $this->hasFailedProcessing();

        return [
            'id' => $this->id,
            'url' => $images->url($variants['card'] ?? null),
            'thumb_url' => $images->url($variants['thumb'] ?? null),
            'large_url' => $images->url($variants['large'] ?? null),
            'srcset' => $images->srcset($variants),
            'caption' => $this->caption,
            'sort_order' => $this->sort_order,
            'is_cover' => $this->is_cover,
            'is_processing' => $variants === null && ! $failed,
            'is_failed' => $failed,
            'failed_message' => $failed ? 'Gagal diproses, coba unggah ulang' : null,
        ];
    }
}
