<?php

namespace App\Http\Requests\Api\V1\Sales;

use App\Enums\PermissionKey;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Read access to the bookings & sales area: bookings.manage or sales.manage.
 */
class SalesAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->canAny([PermissionKey::BookingsManage->value, PermissionKey::SalesManage->value]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
