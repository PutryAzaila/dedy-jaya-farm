<?php

namespace App\Http\Requests\Api\V1\Animals;

use App\Http\Requests\Api\V1\BulkActionRequest;
use App\Models\Animal;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Restore several animals from "Sampah" (only animals that are in the trash). Needs dashboard:animals:restore.
 */
class BulkRestoreAnimalsRequest extends BulkActionRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('restore', Animal::class) ?? false;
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
