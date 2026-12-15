<?php

namespace App\Http\Requests\Api\V1\Qr;

use App\Http\Requests\Api\V1\BulkActionRequest;
use App\Models\QrTag;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Delete several QR tags (unused ones only; the service skips the rest). Needs dashboard:qr:delete.
 */
class BulkDeleteQrTagsRequest extends BulkActionRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('delete', QrTag::class) ?? false;
    }

    protected function scope(): Exists
    {
        return Rule::exists('qr_tags', 'id');
    }

    protected function itemNoun(): string
    {
        return 'QR';
    }
}
