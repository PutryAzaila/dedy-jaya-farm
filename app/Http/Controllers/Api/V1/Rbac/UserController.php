<?php

namespace App\Http\Controllers\Api\V1\Rbac;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Rbac\ListUsersRequest;
use App\Http\Requests\Api\V1\Rbac\ResetUserPasswordRequest;
use App\Http\Requests\Api\V1\Rbac\UserRequest;
use App\Http\Resources\V1\Rbac\RoleOptionResource;
use App\Http\Resources\V1\Rbac\UserResource;
use App\Models\User;
use App\Services\Rbac\RoleManagementService;
use App\Services\Rbac\UserManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Staff accounts (dashboard:users:*). Owner-only rules live in UserManagementService.
 */
class UserController extends ApiController
{
    public function __construct(private readonly UserManagementService $users) {}

    public function index(ListUsersRequest $request): AnonymousResourceCollection
    {
        return UserResource::collection($this->users->list($request->validated()));
    }

    public function roleOptions(RoleManagementService $roles): AnonymousResourceCollection
    {
        Gate::authorize('viewRoleOptions', User::class);

        return RoleOptionResource::collection($roles->options());
    }

    public function show(User $user): UserResource
    {
        Gate::authorize('view', $user);

        return UserResource::make($this->users->show($user));
    }

    public function store(UserRequest $request): JsonResponse
    {
        $user = $this->users->create($request->user(), $request->validated());

        return UserResource::make($user)
            ->additional(['message' => "Akun {$user->name} sudah dibuat. Beri tahu email dan kata sandinya."])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UserRequest $request, User $user): JsonResponse
    {
        $user = $this->users->update($request->user(), $user, $request->validated());

        return UserResource::make($user)->additional(['message' => "Data {$user->name} sudah disimpan."])->response();
    }

    public function deactivate(Request $request, User $user): JsonResponse
    {
        Gate::authorize('deactivate', $user);

        $user = $this->users->deactivate($request->user(), $user);

        return UserResource::make($user)
            ->additional(['message' => "Akun {$user->name} dinonaktifkan. {$user->name} tidak bisa masuk lagi."])
            ->response();
    }

    public function activate(Request $request, User $user): JsonResponse
    {
        Gate::authorize('activate', $user);

        $user = $this->users->activate($request->user(), $user);

        return UserResource::make($user)->additional(['message' => "Akun {$user->name} aktif kembali."])->response();
    }

    public function resetPassword(ResetUserPasswordRequest $request, User $user): JsonResponse
    {
        $this->users->resetPassword(
            $request->user(),
            $user,
            $request->validated('password'),
            $request->hasSession() ? $request->session()->getId() : null,
        );

        return $this->message("Kata sandi {$user->name} sudah diganti. Beri tahu kata sandi baru kepadanya.");
    }
}
