<?php

namespace App\Http\Requests\Api\V1\Rbac;

use App\Enums\PermissionKey;
use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Models\Role;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Create or update a role. is_system / is_owner / slug are never accepted.
 */
class RoleRequest extends ApiFormRequest
{
    /**
     * RolePolicy::create, or RolePolicy::update for PUT (only owners edit the owner role).
     */
    public function authorize(): Response
    {
        return $this->route('role') instanceof Role
            ? Gate::forUser($this->user())->inspect('update', $this->route('role'))
            : Gate::forUser($this->user())->inspect('create', Role::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var ?Role $role */
        $role = $this->route('role');

        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('roles', 'name')->ignore($role?->getKey())],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', 'distinct', Rule::in(PermissionKey::values())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'Nama peran ini sudah dipakai.',
            'permissions.*.in' => 'Hak akses yang dipilih tidak dikenal.',
            'permissions.*.string' => 'Hak akses yang dipilih tidak dikenal.',
            'permissions.present' => 'Pilih hak akses untuk peran ini (boleh kosong).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nama peran'];
    }
}
