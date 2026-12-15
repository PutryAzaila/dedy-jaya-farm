<?php

use App\Http\Controllers\Web\Animals\AnimalPageController;
use Illuminate\Support\Facades\Route;

/*
| /dashboard/ternak list, /dashboard/ternak/baru, /dashboard/ternak/{animal}, edit, trash (animals module).
*/

Route::middleware('auth')->prefix('dashboard/ternak')->name('dashboard.animals.')->controller(AnimalPageController::class)->group(function (): void {
    Route::get('/', 'index')->middleware('can:animals.view')->name('index');
    Route::get('baru', 'create')->middleware('can:animals.create')->name('create');
    Route::get('sampah', 'trash')->middleware('can:animals.delete')->name('trash');
    Route::get('{animal}', 'show')->whereNumber('animal')->middleware('can:animals.view')->name('show');
    Route::get('{animal}/ubah', 'edit')->whereNumber('animal')->middleware('can:animals.update')->name('edit');
});
