<?php

namespace App\Http\Requests\Api\V1\Animals;

use App\Enums\PermissionKey;
use App\Http\Requests\Api\V1\BulkActionRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Restore several animals from "Sampah" (only animals that are in the trash). Needs dashboard:animals:restore.
 */
class BulkRestoreAnimalsRequest extends BulkActionRequest
{
    protected function permission(): PermissionKey
    {
        return PermissionKey::AnimalsRestore;
    }

    protected function scope(): Exists
    {
        return Rule::exists('animals', 'id')->whereNotNull('deleted_at');
    }

    protected function itemNoun(): string
    {
        return 'ternak';
    }
}
