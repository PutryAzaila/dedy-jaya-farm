<?php

namespace App\Http\Requests\Api\V1\Animals;

use App\Enums\PermissionKey;
use App\Http\Requests\Api\V1\BulkActionRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Move several animals (not yet in the trash) to "Sampah". Needs dashboard:animals:delete.
 */
class BulkTrashAnimalsRequest extends BulkActionRequest
{
    protected function permission(): PermissionKey
    {
        return PermissionKey::AnimalsDelete;
    }

    protected function scope(): Exists
    {
        return Rule::exists('animals', 'id')->withoutTrashed();
    }

    protected function itemNoun(): string
    {
        return 'ternak';
    }
}
