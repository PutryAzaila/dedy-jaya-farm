<?php

namespace App\Providers;

use App\Enums\PermissionKey;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * The one place where gates are registered. Authorization convention of this app:
 *
 * - Routes only authenticate (auth, auth:sanctum) and throttle; they never name a permission
 *   (no ->can(), can: or can.any: middleware). RouteAuthorizationCoverageTest guards this.
 * - Model-backed features have a policy in app/Policies, linked with #[UsePolicy] on the model.
 *   Every policy method checks PermissionKey cases, never hard-coded strings.
 * - Features without a model use a gate: one per PermissionKey (ability = slug) plus the intent
 *   gates below for checks that combine several permissions.
 * - Actions with a FormRequest authorize in FormRequest::authorize() (runs before validation,
 *   so an unauthorized user gets 403, never 422). Actions without one call Gate::authorize()
 *   as the first statement of the controller method. Route model binding runs earlier, so a
 *   missing model is still 404.
 *
 * Gate::before grants everything (except ABILITIES_WITHOUT_OWNER_BYPASS) to active members of
 * the protected owner role (roles.is_owner) and returns null otherwise; it never grants a blanket
 * bypass to any other role. Inactive users are denied because User::hasPermission()/isOwner()
 * return false for them.
 */
class AuthorizationServiceProvider extends ServiceProvider
{
    /**
     * Abilities the owner bypass never grants: their gate/policy always decides
     * (e.g. AnimalPolicy::forceDelete is false for everyone).
     *
     * @var list<string>
     */
    public const array ABILITIES_WITHOUT_OWNER_BYPASS = ['forceDelete'];

    public function boot(): void
    {
        Gate::before(fn (User $user, string $ability): ?bool => $user->isOwner()
            && ! in_array($ability, self::ABILITIES_WITHOUT_OWNER_BYPASS, true) ? true : null);

        $this->definePermissionGates();
        $this->defineIntentGates();
        $this->defineEscalationGates();
    }

    /**
     * One gate per PermissionKey, e.g. Gate::authorize(PermissionKey::SettingsView->value).
     */
    private function definePermissionGates(): void
    {
        foreach (PermissionKey::cases() as $permission) {
            Gate::define($permission->value, fn (User $user): bool => $user->hasPermission($permission));
        }
    }

    /**
     * Model-less checks that pass with any one of several permissions.
     */
    private function defineIntentGates(): void
    {
        /* The "Booking & Penjualan" area: page, menu item and overview. */
        Gate::define('view-sales-area', fn (User $user): bool => $user->hasAnyPermission(...PermissionKey::salesArea()));

        /* Animal picker of the weigh / health recording screens. */
        Gate::define('view-record-picker', fn (User $user): bool => $user->hasAnyPermission(
            PermissionKey::WeightsCreate,
            PermissionKey::HealthCreate,
        ));

        /* Buyer search of the booking, sale and booking-request confirmation sheets. */
        Gate::define('lookup-buyers', fn (User $user): bool => $user->hasAnyPermission(
            PermissionKey::BookingsCreate,
            PermissionKey::SalesCreate,
            PermissionKey::BookingRequestsConfirm,
        ));

        /* Animal search of the booking and sale sheets. */
        Gate::define('lookup-sale-animals', fn (User $user): bool => $user->hasAnyPermission(
            PermissionKey::BookingsCreate,
            PermissionKey::SalesCreate,
        ));
    }

    /**
     * Anti-escalation gates for the users/roles modules (used by UserPolicy and RolePolicy):
     * - "manage-owners": only owners may assign/remove the owner role, edit an is_owner role,
     *   or edit/deactivate an owner account.
     * - "grant-permission" (slug|PermissionKey): a role editor may only tick permissions they
     *   hold themselves.
     */
    private function defineEscalationGates(): void
    {
        Gate::define('manage-owners', fn (User $user): bool => $user->isOwner());

        Gate::define('grant-permission', fn (User $user, PermissionKey|string $permission): bool => $user->hasPermission($permission));
    }
}
