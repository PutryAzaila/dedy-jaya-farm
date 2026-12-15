<?php

use App\Http\Controllers\Api\V1\Rbac\RoleController;
use App\Http\Controllers\Api\V1\Rbac\UserController;
use Illuminate\Support\Facades\Route;

/*
| Users, roles and permissions management (users.manage, roles.manage).
|
| Loaded inside the /api/v1 prefix group with route name prefix "api.v1.".
*/

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
    Route::middleware('can:users.manage')->group(function (): void {
        Route::get('users/role-options', [UserController::class, 'roleOptions'])->name('users.role-options');
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('users/{user}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');
        Route::post('users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');
        Route::put('users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password');
    });

    Route::middleware('can:roles.manage')->group(function (): void {
        Route::get('permissions', [RoleController::class, 'permissions'])->name('permissions.index');
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
        Route::get('roles/{role}', [RoleController::class, 'show'])->name('roles.show');
        Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    });
});
