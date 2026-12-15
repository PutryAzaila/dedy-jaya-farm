<?php

namespace App\Http\Requests\Api\V1\Sales;

use App\Enums\PermissionKey;
use App\Http\Requests\Api\V1\ApiFormRequest;

/**
 * Read access to the bookings & sales area (overview, animal commerce, pickers). Each route narrows
 * this with its own can.any: list; here any bookings/sales permission is enough.
 */
class SalesAreaRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $permissions = [...PermissionKey::salesArea(), PermissionKey::BookingsCreate, PermissionKey::SalesCreate, PermissionKey::BookingRequestsConfirm];

        return (bool) $this->user()?->canAny(array_map(fn (PermissionKey $permission): string => $permission->value, $permissions));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
