<?php

use Illuminate\Support\Facades\Route;

/*
| /dashboard/pengguna (users.manage), /dashboard/peran (roles.manage). Shells only; data via /api/v1.
*/

Route::middleware('auth')->prefix('dashboard')->name('dashboard.')->group(function (): void {
    Route::view('/pengguna', 'dashboard.rbac.users')->middleware('can:users.manage')->name('users.index');
    Route::view('/peran', 'dashboard.rbac.roles')->middleware('can:roles.manage')->name('roles.index');
});
