<?php

namespace App\Http\Controllers\Api\V1\Rbac;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Rbac\RoleRequest;
use App\Http\Resources\V1\Rbac\PermissionGroupResource;
use App\Http\Resources\V1\Rbac\RoleResource;
use App\Models\Role;
use App\Services\Rbac\RoleManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Roles & permissions (dashboard:roles:*).
 */
class RoleController extends ApiController
{
    public function __construct(private readonly RoleManagementService $roles) {}

    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Role::class);

        return RoleResource::collection($this->roles->list());
    }

    public function permissions(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Role::class);

        return PermissionGroupResource::collection($this->roles->permissionGroups($request->user()));
    }

    public function show(Role $role): RoleResource
    {
        Gate::authorize('view', $role);

        return RoleResource::make($this->roles->show($role));
    }

    public function store(RoleRequest $request): JsonResponse
    {
        $role = $this->roles->create($request->user(), $request->validated());

        return RoleResource::make($role)
            ->additional(['message' => "Peran {$role->name} sudah dibuat."])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(RoleRequest $request, Role $role): JsonResponse
    {
        $role = $this->roles->update($request->user(), $role, $request->validated());

        return RoleResource::make($role)->additional(['message' => "Peran {$role->name} sudah disimpan."])->response();
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        Gate::authorize('delete', $role);

        $this->roles->delete($request->user(), $role);

        return $this->message("Peran {$role->name} sudah dihapus.");
    }
}
