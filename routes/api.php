<?php

use App\Enums\PermissionKey;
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
use App\Http\Middleware\AuthorizeAny;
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
    Route::middleware(['auth:sanctum', AuthorizeAny::using(PermissionKey::QrView, PermissionKey::QrPrint)])
        ->prefix('qr-tags/{qrTag}')->whereNumber('qrTag')->name('qr-tags.')
        ->controller(QrTagImageController::class)
        ->group(function (): void {
            Route::get('svg', 'svg')->name('svg');
            Route::get('png', 'png')->name('png');
        });

    /*
    | Dashboard endpoints: every route names the permission it needs (can: / can.any:).
    | FormRequests and policies repeat the check where a request reaches business rules.
    */
    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
        Route::post('auth/logout', [SessionController::class, 'destroy'])->name('auth.logout');

        Route::controller(CurrentUserController::class)->prefix('me')->group(function (): void {
            Route::get('/', 'show')->name('me');
            Route::put('profile', 'updateProfile')->can(PermissionKey::ProfileUpdate)->name('me.profile');
            Route::put('password', 'updatePassword')->can(PermissionKey::ProfileUpdate)->name('me.password');
        });

        Route::prefix('dashboard')->name('dashboard.')->group(function (): void {
            Route::get('today', TodayController::class)->can(PermissionKey::HomeView)->name('today');
            Route::get('stats', StatsController::class)->can(PermissionKey::HomeView)->name('stats');
            Route::get('reports', ReportController::class)->can(PermissionKey::ReportsView)->name('reports');
        });

        /*
        | Animals: breeds lookup, trash, CRUD, archive, visibility and photos.
        */
        Route::controller(BreedController::class)->prefix('breeds')->name('breeds.')->group(function (): void {
            Route::get('/', 'index')
                ->middleware(AuthorizeAny::using(PermissionKey::BreedsView, PermissionKey::AnimalsCreate, PermissionKey::AnimalsUpdate))
                ->name('index');
            Route::post('/', 'store')->can(PermissionKey::BreedsCreate)->name('store');
            Route::put('{breed}', 'update')->whereNumber('breed')->can(PermissionKey::BreedsUpdate)->name('update');
            Route::delete('{breed}', 'destroy')->whereNumber('breed')->can(PermissionKey::BreedsDelete)->name('destroy');
        });

        Route::controller(AnimalTrashController::class)->group(function (): void {
            Route::get('animals/trash', 'index')->can(PermissionKey::AnimalsRestore)->name('animals.trash');
            Route::post('animals/{animal}/restore', 'restore')->withTrashed()->whereNumber('animal')->can(PermissionKey::AnimalsRestore)->name('animals.restore');
        });

        /*
        | Bulk actions answer {data: {processed, skipped}, message}; refused items are skipped with a reason.
        */
        Route::controller(AnimalBulkController::class)->prefix('animals')->name('animals.')->group(function (): void {
            Route::post('bulk/publish', 'publish')->can(PermissionKey::AnimalsPublish)->name('bulk.publish');
            Route::post('bulk/trash', 'trash')->can(PermissionKey::AnimalsDelete)->name('bulk.trash');
            Route::post('trash/bulk-restore', 'restore')->can(PermissionKey::AnimalsRestore)->name('trash.bulk-restore');
        });

        Route::apiResource('animals', AnimalController::class)
            ->whereNumber('animal')
            ->middlewareFor(['index', 'show'], 'can:'.PermissionKey::AnimalsView->value)
            ->middlewareFor('store', 'can:'.PermissionKey::AnimalsCreate->value)
            ->middlewareFor('update', 'can:'.PermissionKey::AnimalsUpdate->value)
            ->middlewareFor('destroy', 'can:'.PermissionKey::AnimalsDelete->value);

        Route::prefix('animals/{animal}')->whereNumber('animal')->name('animals.')->group(function (): void {
            Route::post('archive', [AnimalArchiveController::class, 'store'])->can(PermissionKey::AnimalsArchive)->name('archive');
            Route::post('unarchive', [AnimalArchiveController::class, 'destroy'])->can(PermissionKey::AnimalsArchive)->name('unarchive');
            Route::patch('publish', [AnimalVisibilityController::class, 'publish'])->can(PermissionKey::AnimalsPublish)->name('publish');
            Route::patch('qurban', [AnimalVisibilityController::class, 'qurban'])->can(PermissionKey::AnimalsUpdate)->name('qurban');

            Route::controller(AnimalPhotoController::class)->prefix('photos')->name('photos.')->group(function (): void {
                Route::get('/', 'index')->can(PermissionKey::AnimalsView)->name('index');
                Route::post('/', 'store')->can(PermissionKey::AnimalPhotosManage)->name('store');
                Route::patch('order', 'reorder')->can(PermissionKey::AnimalPhotosManage)->name('order');

                Route::scopeBindings()->whereNumber('photo')->group(function (): void {
                    Route::patch('{photo}/cover', 'cover')->can(PermissionKey::AnimalPhotosManage)->name('cover');
                    Route::delete('{photo}', 'destroy')->can(PermissionKey::AnimalPhotosManage)->name('destroy');
                });
            });
        });

        /*
        | Weight records and health records / scheduled tasks. {weightRecord} / {healthRecord}
        | only resolve records whose animal is not in the trash; {deletedWeightRecord} /
        | {deletedHealthRecord} resolve trashed records for the undo (RecordsServiceProvider).
        */
        Route::controller(RecordAnimalController::class)->prefix('records/animals')->name('records.animals.')
            ->middleware(AuthorizeAny::using(PermissionKey::WeightsCreate, PermissionKey::HealthCreate))
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('{animal}', 'show')->name('show');
            });

        Route::controller(WeightRecordController::class)->group(function (): void {
            Route::get('animals/{animal}/weights', 'index')->can(PermissionKey::WeightsView)->name('animals.weights.index');
            Route::post('animals/{animal}/weights', 'store')->can(PermissionKey::WeightsCreate)->name('animals.weights.store');
            Route::patch('weights/{weightRecord}', 'update')->can(PermissionKey::WeightsUpdate)->name('weights.update');
            Route::delete('weights/{weightRecord}', 'destroy')->can(PermissionKey::WeightsDelete)->name('weights.destroy');
            Route::post('weights/{deletedWeightRecord}/restore', 'restore')->can(PermissionKey::WeightsDelete)->name('weights.restore');
        });

        Route::controller(HealthTaskController::class)->prefix('health-tasks')->name('health-tasks.')->group(function (): void {
            Route::get('/', 'index')->can(PermissionKey::HealthView)->name('index');
            Route::get('summary', 'summary')->can(PermissionKey::HealthView)->name('summary');
        });

        Route::post('health-records/bulk-complete', HealthTaskBulkCompleteController::class)->can(PermissionKey::HealthComplete)->name('health-records.bulk-complete');

        Route::controller(HealthRecordController::class)->group(function (): void {
            Route::get('animals/{animal}/health-records', 'index')->can(PermissionKey::HealthView)->name('animals.health-records.index');
            Route::post('animals/{animal}/health-records', 'store')->can(PermissionKey::HealthCreate)->name('animals.health-records.store');
            Route::patch('health-records/{healthRecord}', 'update')->can(PermissionKey::HealthUpdate)->name('health-records.update');
            Route::patch('health-records/{healthRecord}/complete', 'complete')->can(PermissionKey::HealthComplete)->name('health-records.complete');
            Route::patch('health-records/{healthRecord}/skip', 'skip')->can(PermissionKey::HealthComplete)->name('health-records.skip');
            Route::patch('health-records/{healthRecord}/reopen', 'reopen')->can(PermissionKey::HealthComplete)->name('health-records.reopen');
            Route::delete('health-records/{healthRecord}', 'destroy')->can(PermissionKey::HealthDelete)->name('health-records.destroy');
            Route::post('health-records/{deletedHealthRecord}/restore', 'restore')->can(PermissionKey::HealthDelete)->name('health-records.restore');
        });

        /*
        | Bookings, booking requests and sales incl. corrections.
        */
        Route::controller(SalesOverviewController::class)->group(function (): void {
            Route::get('sales-overview', 'overview')->middleware(AuthorizeAny::using(...PermissionKey::salesArea()))->name('sales-overview');
            Route::get('animals/{animal}/commerce', 'animal')
                ->middleware(AuthorizeAny::using(PermissionKey::BookingsView, PermissionKey::SalesView))
                ->name('animals.commerce');
        });

        Route::controller(BookingRequestController::class)->prefix('booking-requests')->name('booking-requests.')->group(function (): void {
            Route::get('/', 'index')->can(PermissionKey::BookingRequestsView)->name('index');
            Route::post('{bookingRequest}/confirm', 'confirm')->can(PermissionKey::BookingRequestsConfirm)->name('confirm');
            Route::post('{bookingRequest}/reject', 'reject')->can(PermissionKey::BookingRequestsReject)->name('reject');
        });

        Route::controller(BookingController::class)->group(function (): void {
            Route::get('bookings', 'index')->can(PermissionKey::BookingsView)->name('bookings.index');
            Route::post('animals/{animal}/bookings', 'store')->can(PermissionKey::BookingsCreate)->name('animals.bookings.store');
            Route::patch('bookings/{booking}', 'update')->can(PermissionKey::BookingsExtend)->name('bookings.update');
            Route::post('bookings/{booking}/cancel', 'cancel')->can(PermissionKey::BookingsCancel)->name('bookings.cancel');
        });

        Route::controller(SalesLookupController::class)->prefix('sales')->name('sales.')->group(function (): void {
            Route::get('buyers', 'buyers')
                ->middleware(AuthorizeAny::using(PermissionKey::BookingsCreate, PermissionKey::SalesCreate, PermissionKey::BookingRequestsConfirm))
                ->name('buyers');
            Route::get('animal-options', 'animals')
                ->middleware(AuthorizeAny::using(PermissionKey::BookingsCreate, PermissionKey::SalesCreate))
                ->name('animal-options');
        });

        Route::controller(SaleController::class)->group(function (): void {
            Route::get('sales', 'index')->can(PermissionKey::SalesView)->name('sales.index');
            Route::post('animals/{animal}/sale', 'store')->can(PermissionKey::SalesCreate)->name('animals.sale.store');
        });

        Route::controller(SaleCorrectionController::class)->group(function (): void {
            Route::get('sale-corrections', 'index')->can(PermissionKey::SaleCorrectionsView)->name('sale-corrections.index');
            Route::post('sales/{sale}/correction', 'store')->can(PermissionKey::SaleCorrectionsCreate)->missing(fn (Request $request) => app()->call(SaleCorrectionController::class.'@saleMissing', ['request' => $request]))->name('sales.correction.store');
        });

        /*
        | QR tags: create, assign, release and scan statistics.
        */
        Route::prefix('qr-tags')->name('qr-tags.')->group(function (): void {
            Route::controller(QrTagController::class)->group(function (): void {
                Route::get('/', 'index')->can(PermissionKey::QrView)->name('index');
                Route::get('stats', 'stats')->can(PermissionKey::QrView)->name('stats');
                Route::get('animal-options', 'animalOptions')->can(PermissionKey::QrAssign)->name('animal-options');
                Route::post('/', 'store')->can(PermissionKey::QrCreate)->name('store');
                Route::post('bulk', 'bulkStore')->can(PermissionKey::QrCreate)->name('bulk');
                Route::post('bulk-delete', QrTagBulkDeleteController::class)->can(PermissionKey::QrDelete)->name('bulk-delete');
                Route::get('{qrTag}', 'show')->whereNumber('qrTag')->can(PermissionKey::QrView)->name('show');
                Route::patch('{qrTag}', 'update')->whereNumber('qrTag')->can(PermissionKey::QrUpdate)->name('update');
                Route::delete('{qrTag}', 'destroy')->whereNumber('qrTag')->can(PermissionKey::QrDelete)->name('destroy');
            });

            Route::controller(QrTagAssignmentController::class)->prefix('{qrTag}')->whereNumber('qrTag')->group(function (): void {
                Route::post('assign', 'store')->can(PermissionKey::QrAssign)->name('assign');
                Route::post('release', 'destroy')->can(PermissionKey::QrRelease)->name('release');
            });
        });

        Route::controller(AnimalQrTagController::class)->prefix('animals/{animal}/qr-tag')->whereNumber('animal')->name('animals.qr-tag.')->group(function (): void {
            Route::get('/', 'show')->can(PermissionKey::QrView)->name('show');
            Route::post('/', 'store')->can(PermissionKey::QrCreate)->can(PermissionKey::QrAssign)->name('store');
            Route::delete('/', 'destroy')->can(PermissionKey::QrRelease)->name('destroy');
        });

        /*
        | Site settings (public settings live under /public/settings).
        */
        Route::prefix('settings')->name('settings.')->group(function (): void {
            Route::get('/', [SettingsController::class, 'index'])->can(PermissionKey::SettingsView)->name('index');
            Route::get('featured-animals', FeaturedAnimalController::class)->can(PermissionKey::SettingsUpdate)->name('featured-animals');
            Route::post('logo', [SettingsLogoController::class, 'store'])->can(PermissionKey::SettingsUpdate)->name('logo.store');
            Route::delete('logo', [SettingsLogoController::class, 'destroy'])->can(PermissionKey::SettingsUpdate)->name('logo.destroy');
            Route::put('{group}', [SettingsController::class, 'update'])->can(PermissionKey::SettingsUpdate)->name('update');
        });

        /*
        | Users, roles and permissions management.
        */
        Route::controller(UserController::class)->prefix('users')->name('users.')->group(function (): void {
            Route::get('role-options', 'roleOptions')
                ->middleware(AuthorizeAny::using(PermissionKey::UsersCreate, PermissionKey::UsersUpdate))
                ->name('role-options');
            Route::get('/', 'index')->can(PermissionKey::UsersView)->name('index');
            Route::post('/', 'store')->can(PermissionKey::UsersCreate)->name('store');
            Route::get('{user}', 'show')->can(PermissionKey::UsersView)->name('show');
            Route::put('{user}', 'update')->can(PermissionKey::UsersUpdate)->name('update');
            Route::post('{user}/deactivate', 'deactivate')->can(PermissionKey::UsersDeactivate)->name('deactivate');
            Route::post('{user}/activate', 'activate')->can(PermissionKey::UsersDeactivate)->name('activate');
            Route::put('{user}/password', 'resetPassword')->can(PermissionKey::UsersResetPassword)->name('password');
        });

        Route::controller(RoleController::class)->group(function (): void {
            Route::get('permissions', 'permissions')->can(PermissionKey::RolesView)->name('permissions.index');
            Route::get('roles', 'index')->can(PermissionKey::RolesView)->name('roles.index');
            Route::post('roles', 'store')->can(PermissionKey::RolesCreate)->name('roles.store');
            Route::get('roles/{role}', 'show')->can(PermissionKey::RolesView)->name('roles.show');
            Route::put('roles/{role}', 'update')->can(PermissionKey::RolesUpdate)->name('roles.update');
            Route::delete('roles/{role}', 'destroy')->can(PermissionKey::RolesDelete)->name('roles.destroy');
        });
    });
});
