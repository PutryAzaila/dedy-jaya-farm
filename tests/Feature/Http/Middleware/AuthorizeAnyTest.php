<?php

namespace Tests\Feature\Http\Middleware;

use App\Enums\PermissionKey;
use App\Http\Middleware\AuthorizeAny;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class AuthorizeAnyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);

        Route::middleware(['api', 'auth:sanctum', AuthorizeAny::using(PermissionKey::QrView, PermissionKey::QrPrint)])
            ->get('/api/v1/_can-any-test', fn () => ['ok' => true]);
    }

    /**
     * @param  list<PermissionKey>  $permissions
     */
    private function userWith(array $permissions): User
    {
        $user = User::factory()->create();
        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::query()->whereIn('slug', array_map(fn (PermissionKey $key): string => $key->value, $permissions))->pluck('id'));
        $user->roles()->attach($role);
        $user->flushPermissionCache();

        return $user;
    }

    public function test_using_builds_the_middleware_string_from_enums_and_strings(): void
    {
        $this->assertSame('can.any:dashboard:qr:view,dashboard:qr:print', AuthorizeAny::using(PermissionKey::QrView, PermissionKey::QrPrint));
        $this->assertSame('can.any:a,b', AuthorizeAny::using('a', 'b'));
    }

    public function test_one_of_the_abilities_is_enough(): void
    {
        $this->actingAs($this->userWith([PermissionKey::QrPrint]))->getJson('/api/v1/_can-any-test')->assertOk()->assertExactJson(['ok' => true]);
        $this->actingAs($this->userWith([PermissionKey::QrView]))->getJson('/api/v1/_can-any-test')->assertOk();
    }

    public function test_none_of_the_abilities_is_forbidden(): void
    {
        $this->actingAs($this->userWith([PermissionKey::AnimalsView]))->getJson('/api/v1/_can-any-test')->assertForbidden();
    }

    public function test_guest_gets_401_from_the_auth_middleware_first(): void
    {
        $this->getJson('/api/v1/_can-any-test')->assertUnauthorized();
    }

    public function test_handle_without_a_user_throws_an_authorization_exception(): void
    {
        $this->expectException(AuthorizationException::class);

        app(AuthorizeAny::class)->handle(Request::create('/'), fn (): Response => new Response('ok'), PermissionKey::QrView->value);
    }

    public function test_handle_with_an_unknown_ability_denies(): void
    {
        $request = Request::create('/');
        $request->setUserResolver(fn () => User::factory()->owner()->create());

        $response = app(AuthorizeAny::class)->handle($request, fn (): Response => new Response('ok'), PermissionKey::QrView->value);
        $this->assertSame('ok', $response->getContent());

        $this->expectException(AuthorizationException::class);
        $request->setUserResolver(fn () => User::factory()->worker()->create());
        app(AuthorizeAny::class)->handle($request, fn (): Response => new Response('ok'), 'not:a:permission');
    }
}
