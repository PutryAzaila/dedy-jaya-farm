<?php

use App\Http\Controllers\Api\V1\Animals\AnimalArchiveController;
use App\Http\Controllers\Api\V1\Animals\AnimalBulkController;
use App\Http\Controllers\Api\V1\Animals\AnimalController;
use App\Http\Controllers\Api\V1\Animals\AnimalPhotoController;
use App\Http\Controllers\Api\V1\Animals\AnimalTrashController;
use App\Http\Controllers\Api\V1\Animals\AnimalVisibilityController;
use App\Http\Controllers\Api\V1\Animals\BreedController;
use App\Http\Controllers\Api\V1\Auth\CurrentUserController;
use App\Http\Controllers\Api\V1\Auth\SessionController;
use App\Http\Controllers\Api\V1\Dashboard\ReportController;
use App\Http\Controllers\Api\V1\Dashboard\StatsController;
use App\Http\Controllers\Api\V1\Dashboard\TodayController;
use App\Http\Controllers\Api\V1\Public\PublicAnimalController;
use App\Http\Controllers\Api\V1\Public\PublicBreedController;
use App\Http\Controllers\Api\V1\Public\PublicSettingsController;
use App\Http\Controllers\Api\V1\Qr\AnimalQrTagController;
use App\Http\Controllers\Api\V1\Qr\QrTagAssignmentController;
use App\Http\Controllers\Api\V1\Qr\QrTagBulkDeleteController;
use App\Http\Controllers\Api\V1\Qr\QrTagController;
use App\Http\Controllers\Api\V1\Qr\QrTagImageController;
use App\Http\Controllers\Api\V1\Rbac\RoleController;
use App\Http\Controllers\Api\V1\Rbac\UserController;
use App\Http\Controllers\Api\V1\Records\HealthRecordController;
use App\Http\Controllers\Api\V1\Records\HealthTaskBulkCompleteController;
use App\Http\Controllers\Api\V1\Records\HealthTaskController;
use App\Http\Controllers\Api\V1\Records\RecordAnimalController;
use App\Http\Controllers\Api\V1\Records\WeightRecordController;
use App\Http\Controllers\Api\V1\Sales\BookingController;
use App\Http\Controllers\Api\V1\Sales\BookingRequestController;
use App\Http\Controllers\Api\V1\Sales\SaleController;
use App\Http\Controllers\Api\V1\Sales\SaleCorrectionController;
use App\Http\Controllers\Api\V1\Sales\SalesLookupController;
use App\Http\Controllers\Api\V1\Sales\SalesOverviewController;
use App\Http\Controllers\Api\V1\Search\SearchController;
use App\Http\Controllers\Api\V1\Settings\FeaturedAnimalController;
use App\Http\Controllers\Api\V1\Settings\SettingsController;
use App\Http\Controllers\Api\V1\Settings\SettingsLogoController;
use App\Http\Controllers\Api\V1\Setup\SetupController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes (/api/v1, route names "api.v1.*")
|--------------------------------------------------------------------------
|
| Public endpoints use the "public-api", "search", "booking-requests" and
| "login" rate limiters. Dashboard endpoints use Sanctum SPA cookie auth.
|
*/

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    /*
    | Public catalog, animal detail, breeds and settings.
    */
    Route::prefix('public')->name('public.')->middleware('throttle:public-api')->controller(PublicAnimalController::class)->group(function (): void {
        Route::get('animals', 'index')->name('animals.index');
        Route::get('animals/{slug}', 'show')->name('animals.show');
        Route::get('animals/{slug}/weights', 'weights')->name('animals.weights');
        Route::get('animals/{slug}/health', 'health')->name('animals.health');
        Route::get('breeds', [PublicBreedController::class, 'index'])->name('breeds.index');
        Route::get('settings', PublicSettingsController::class)->name('settings.show');
    });

    Route::controller(SearchController::class)->middleware('throttle:search')->group(function (): void {
        Route::get('search', 'index')->name('search');
        Route::get('search/suggest', 'suggest')->name('search.suggest');
    });

    Route::post('booking-requests', [BookingRequestController::class, 'submit'])
        ->middleware('throttle:booking-requests')
        ->name('booking-requests.store');

    /*
    | Setup wizard (reachable before setup is complete) and authentication.
    */
    Route::controller(SetupController::class)->group(function (): void {
        Route::get('setup', 'show')->middleware('throttle:public-api')->name('setup.show');
        Route::post('setup', 'store')->middleware('throttle:login')->name('setup.store');
    });

    Route::post('auth/login', [SessionController::class, 'store'])->middleware('throttle:login')->name('auth.login');

    /*
    | QR images are not rate limited: the QR page shows one thumbnail per tag (cached server-side).
    */
    Route::middleware('auth:sanctum')
        ->prefix('qr-tags/{qrTag}')->whereNumber('qrTag')->name('qr-tags.')
        ->controller(QrTagImageController::class)
        ->group(function (): void {
            Route::get('svg', 'svg')->name('svg');
            Route::get('png', 'png')->name('png');
        });

    /*
    | Dashboard endpoints: routes only authenticate and throttle. Permissions are checked by
    | policies and gates (AuthorizationServiceProvider): in the FormRequest's authorize() or as
    | the first statement of the controller method.
    */
    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
        Route::post('auth/logout', [SessionController::class, 'destroy'])->name('auth.logout');

        Route::controller(CurrentUserController::class)->prefix('me')->group(function (): void {
            Route::get('/', 'show')->name('me');
            Route::put('profile', 'updateProfile')->name('me.profile');
            Route::put('password', 'updatePassword')->name('me.password');
        });

        Route::prefix('dashboard')->name('dashboard.')->group(function (): void {
            Route::get('today', TodayController::class)->name('today');
            Route::get('stats', StatsController::class)->name('stats');
            Route::get('reports', ReportController::class)->name('reports');
        });

        /*
        | Animals: breeds lookup, trash, CRUD, archive, visibility and photos.
        */
        Route::controller(BreedController::class)->prefix('breeds')->name('breeds.')->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('{breed}', 'update')->whereNumber('breed')->name('update');
            Route::delete('{breed}', 'destroy')->whereNumber('breed')->name('destroy');
        });

        Route::controller(AnimalTrashController::class)->group(function (): void {
            Route::get('animals/trash', 'index')->name('animals.trash');
            Route::post('animals/{animal}/restore', 'restore')->withTrashed()->whereNumber('animal')->name('animals.restore');
        });

        /*
        | Bulk actions answer {data: {processed, skipped}, message}; refused items are skipped with a reason.
        */
        Route::controller(AnimalBulkController::class)->prefix('animals')->name('animals.')->group(function (): void {
            Route::post('bulk/publish', 'publish')->name('bulk.publish');
            Route::post('bulk/trash', 'trash')->name('bulk.trash');
            Route::post('trash/bulk-restore', 'restore')->name('trash.bulk-restore');
        });

        Route::apiResource('animals', AnimalController::class)
            ->whereNumber('animal');

        Route::prefix('animals/{animal}')->whereNumber('animal')->name('animals.')->group(function (): void {
            Route::post('archive', [AnimalArchiveController::class, 'store'])->name('archive');
            Route::post('unarchive', [AnimalArchiveController::class, 'destroy'])->name('unarchive');
            Route::patch('publish', [AnimalVisibilityController::class, 'publish'])->name('publish');
            Route::patch('qurban', [AnimalVisibilityController::class, 'qurban'])->name('qurban');

            Route::controller(AnimalPhotoController::class)->prefix('photos')->name('photos.')->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::patch('order', 'reorder')->name('order');

                Route::scopeBindings()->whereNumber('photo')->group(function (): void {
                    Route::patch('{photo}/cover', 'cover')->name('cover');
                    Route::delete('{photo}', 'destroy')->name('destroy');
                });
            });
        });

        /*
        | Weight records and health records / scheduled tasks. {weightRecord} / {healthRecord}
        | only resolve records whose animal is not in the trash; {deletedWeightRecord} /
        | {deletedHealthRecord} resolve trashed records for the undo (RecordsServiceProvider).
        */
        Route::controller(RecordAnimalController::class)->prefix('records/animals')->name('records.animals.')->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::get('{animal}', 'show')->name('show');
        });

        Route::controller(WeightRecordController::class)->group(function (): void {
            Route::get('animals/{animal}/weights', 'index')->name('animals.weights.index');
            Route::post('animals/{animal}/weights', 'store')->name('animals.weights.store');
            Route::patch('weights/{weightRecord}', 'update')->name('weights.update');
            Route::delete('weights/{weightRecord}', 'destroy')->name('weights.destroy');
            Route::post('weights/{deletedWeightRecord}/restore', 'restore')->name('weights.restore');
        });

        Route::controller(HealthTaskController::class)->prefix('health-tasks')->name('health-tasks.')->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::get('summary', 'summary')->name('summary');
        });

        Route::post('health-records/bulk-complete', HealthTaskBulkCompleteController::class)->name('health-records.bulk-complete');

        Route::controller(HealthRecordController::class)->group(function (): void {
            Route::get('animals/{animal}/health-records', 'index')->name('animals.health-records.index');
            Route::post('animals/{animal}/health-records', 'store')->name('animals.health-records.store');
            Route::patch('health-records/{healthRecord}', 'update')->name('health-records.update');
            Route::patch('health-records/{healthRecord}/complete', 'complete')->name('health-records.complete');
            Route::patch('health-records/{healthRecord}/skip', 'skip')->name('health-records.skip');
            Route::patch('health-records/{healthRecord}/reopen', 'reopen')->name('health-records.reopen');
            Route::delete('health-records/{healthRecord}', 'destroy')->name('health-records.destroy');
            Route::post('health-records/{deletedHealthRecord}/restore', 'restore')->name('health-records.restore');
        });

        /*
        | Bookings, booking requests and sales incl. corrections.
        */
        Route::controller(SalesOverviewController::class)->group(function (): void {
            Route::get('sales-overview', 'overview')->name('sales-overview');
            Route::get('animals/{animal}/commerce', 'animal')->name('animals.commerce');
        });

        Route::controller(BookingRequestController::class)->prefix('booking-requests')->name('booking-requests.')->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::post('{bookingRequest}/confirm', 'confirm')->name('confirm');
            Route::post('{bookingRequest}/reject', 'reject')->name('reject');
        });

        Route::controller(BookingController::class)->group(function (): void {
            Route::get('bookings', 'index')->name('bookings.index');
            Route::post('animals/{animal}/bookings', 'store')->name('animals.bookings.store');
            Route::patch('bookings/{booking}', 'update')->name('bookings.update');
            Route::post('bookings/{booking}/cancel', 'cancel')->name('bookings.cancel');
        });

        Route::controller(SalesLookupController::class)->prefix('sales')->name('sales.')->group(function (): void {
            Route::get('buyers', 'buyers')->name('buyers');
            Route::get('animal-options', 'animals')->name('animal-options');
        });

        Route::controller(SaleController::class)->group(function (): void {
            Route::get('sales', 'index')->name('sales.index');
            Route::post('animals/{animal}/sale', 'store')->name('animals.sale.store');
        });

        Route::controller(SaleCorrectionController::class)->group(function (): void {
            Route::get('sale-corrections', 'index')->name('sale-corrections.index');
            Route::post('sales/{sale}/correction', 'store')->missing(fn (Request $request) => app()->call(SaleCorrectionController::class.'@saleMissing', ['request' => $request]))->name('sales.correction.store');
        });

        /*
        | QR tags: create, assign, release and scan statistics.
        */
        Route::prefix('qr-tags')->name('qr-tags.')->group(function (): void {
            Route::controller(QrTagController::class)->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('stats', 'stats')->name('stats');
                Route::get('animal-options', 'animalOptions')->name('animal-options');
                Route::post('/', 'store')->name('store');
                Route::post('bulk', 'bulkStore')->name('bulk');
                Route::post('bulk-delete', QrTagBulkDeleteController::class)->name('bulk-delete');
                Route::get('{qrTag}', 'show')->whereNumber('qrTag')->name('show');
                Route::patch('{qrTag}', 'update')->whereNumber('qrTag')->name('update');
                Route::delete('{qrTag}', 'destroy')->whereNumber('qrTag')->name('destroy');
            });

            Route::controller(QrTagAssignmentController::class)->prefix('{qrTag}')->whereNumber('qrTag')->group(function (): void {
                Route::post('assign', 'store')->name('assign');
                Route::post('release', 'destroy')->name('release');
            });
        });

        Route::controller(AnimalQrTagController::class)->prefix('animals/{animal}/qr-tag')->whereNumber('animal')->name('animals.qr-tag.')->group(function (): void {
            Route::get('/', 'show')->name('show');
            Route::post('/', 'store')->name('store');
            Route::delete('/', 'destroy')->name('destroy');
        });

        /*
        | Site settings (public settings live under /public/settings).
        */
        Route::prefix('settings')->name('settings.')->group(function (): void {
            Route::get('/', [SettingsController::class, 'index'])->name('index');
            Route::get('featured-animals', FeaturedAnimalController::class)->name('featured-animals');
            Route::post('logo', [SettingsLogoController::class, 'store'])->name('logo.store');
            Route::delete('logo', [SettingsLogoController::class, 'destroy'])->name('logo.destroy');
            Route::put('{group}', [SettingsController::class, 'update'])->name('update');
        });

        /*
        | Users, roles and permissions management.
        */
        Route::controller(UserController::class)->prefix('users')->name('users.')->group(function (): void {
            Route::get('role-options', 'roleOptions')->name('role-options');
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('{user}', 'show')->name('show');
            Route::put('{user}', 'update')->name('update');
            Route::post('{user}/deactivate', 'deactivate')->name('deactivate');
            Route::post('{user}/activate', 'activate')->name('activate');
            Route::put('{user}/password', 'resetPassword')->name('password');
        });

        Route::controller(RoleController::class)->group(function (): void {
            Route::get('permissions', 'permissions')->name('permissions.index');
            Route::get('roles', 'index')->name('roles.index');
            Route::post('roles', 'store')->name('roles.store');
            Route::get('roles/{role}', 'show')->name('roles.show');
            Route::put('roles/{role}', 'update')->name('roles.update');
            Route::delete('roles/{role}', 'destroy')->name('roles.destroy');
        });
    });
});
