<?php

namespace App\Providers;

use App\Enums\PermissionKey;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Abilities the owner bypass never grants: their gate/policy always decides
     * (e.g. AnimalPolicy::forceDelete is false for everyone).
     *
     * @var list<string>
     */
    public const array ABILITIES_WITHOUT_OWNER_BYPASS = ['forceDelete'];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        FormRequest::failOnUnknownFields();

        $this->configureAuthorization();
        $this->configureRateLimiting();
    }

    /**
     * One Gate per PermissionKey (ability name = permission slug, e.g. "dashboard:animals:update").
     *
     * Gate::before grants everything (except ABILITIES_WITHOUT_OWNER_BYPASS) to active members
     * of the protected owner role (roles.is_owner). It returns null otherwise, so normal gates
     * and policies decide; it never grants a blanket bypass to any other role. Inactive users
     * are denied because User::hasPermission()/isOwner() return false for them.
     *
     * Anti-escalation gates for the users/roles modules:
     * - "manage-owners": only owners may assign/remove the owner role, edit an is_owner role,
     *   or edit/deactivate an owner account.
     * - "grant-permission" (slug|PermissionKey): a role editor may only tick permissions they
     *   hold themselves.
     */
    private function configureAuthorization(): void
    {
        Gate::before(fn (User $user, string $ability): ?bool => $user->isOwner()
            && ! in_array($ability, self::ABILITIES_WITHOUT_OWNER_BYPASS, true) ? true : null);

        foreach (PermissionKey::cases() as $permission) {
            Gate::define($permission->value, fn (User $user): bool => $user->hasPermission($permission));
        }

        Gate::define('manage-owners', fn (User $user): bool => $user->isOwner());

        Gate::define('grant-permission', fn (User $user, PermissionKey|string $permission): bool => $user->hasPermission($permission));
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)
            ->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('public-api', fn (Request $request): Limit => Limit::perMinute(120)->by($request->ip()));

        RateLimiter::for('search', fn (Request $request): Limit => Limit::perMinute(60)->by($request->ip()));

        RateLimiter::for('booking-requests', fn (Request $request): array => [
            Limit::perMinute(3)->by('minute:'.$request->ip()),
            Limit::perDay(20)->by('day:'.$request->ip()),
        ]);

        RateLimiter::for('login', fn (Request $request): array => [
            Limit::perMinute(5)->by('account:'.mb_strtolower((string) ($request->input('email') ?? $request->input('owner_email'))).'|'.$request->ip()),
            Limit::perMinute(20)->by('ip:'.$request->ip()),
        ]);
    }
}
