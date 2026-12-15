<?php

use App\Http\Controllers\Api\V1\Records\HealthRecordController;
use App\Http\Controllers\Api\V1\Records\HealthTaskController;
use App\Http\Controllers\Api\V1\Records\RecordAnimalController;
use App\Http\Controllers\Api\V1\Records\WeightRecordController;
use Illuminate\Support\Facades\Route;

/*
| Weight records and health records / scheduled tasks (records module).
|
| Loaded inside the /api/v1 prefix group with route name prefix "api.v1.".
| {weightRecord} / {healthRecord} only resolve records whose animal is not in the trash;
| {deletedWeightRecord} / {deletedHealthRecord} resolve trashed records for the undo
| (bindings in App\Providers\RecordsServiceProvider).
*/

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
    Route::middleware('can:animals.view')->group(function (): void {
        Route::get('animals/{animal}/weights', [WeightRecordController::class, 'index'])->name('animals.weights.index');
        Route::get('animals/{animal}/health-records', [HealthRecordController::class, 'index'])->name('animals.health-records.index');
        Route::get('records/animals', [RecordAnimalController::class, 'index'])->name('records.animals.index');
        Route::get('records/animals/{animal}', [RecordAnimalController::class, 'show'])->name('records.animals.show');
    });

    Route::middleware('can:weights.manage')->group(function (): void {
        Route::post('animals/{animal}/weights', [WeightRecordController::class, 'store'])->name('animals.weights.store');
        Route::patch('weights/{weightRecord}', [WeightRecordController::class, 'update'])->name('weights.update');
        Route::delete('weights/{weightRecord}', [WeightRecordController::class, 'destroy'])->name('weights.destroy');
        Route::post('weights/{deletedWeightRecord}/restore', [WeightRecordController::class, 'restore'])->name('weights.restore');
    });

    Route::middleware('can:health.manage')->group(function (): void {
        Route::get('health-tasks', [HealthTaskController::class, 'index'])->name('health-tasks.index');
        Route::get('health-tasks/summary', [HealthTaskController::class, 'summary'])->name('health-tasks.summary');
        Route::post('animals/{animal}/health-records', [HealthRecordController::class, 'store'])->name('animals.health-records.store');
        Route::patch('health-records/{healthRecord}', [HealthRecordController::class, 'update'])->name('health-records.update');
        Route::patch('health-records/{healthRecord}/complete', [HealthRecordController::class, 'complete'])->name('health-records.complete');
        Route::patch('health-records/{healthRecord}/skip', [HealthRecordController::class, 'skip'])->name('health-records.skip');
        Route::patch('health-records/{healthRecord}/reopen', [HealthRecordController::class, 'reopen'])->name('health-records.reopen');
        Route::delete('health-records/{healthRecord}', [HealthRecordController::class, 'destroy'])->name('health-records.destroy');
        Route::post('health-records/{deletedHealthRecord}/restore', [HealthRecordController::class, 'restore'])->name('health-records.restore');
    });
});
