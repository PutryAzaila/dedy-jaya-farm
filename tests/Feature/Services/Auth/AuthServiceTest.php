<?php

namespace Tests\Feature\Services\Auth;

use App\Enums\PermissionKey;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Services\Auth\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): AuthService
    {
        return app(AuthService::class);
    }

    public function test_login_signs_in_and_records_the_time(): void
    {
        $this->travelTo('2026-06-10 08:00:00');
        $user = User::factory()->worker()->create(['email' => 'budi@contoh.test', 'password' => 'Rahasia!2026']);

        $loggedIn = $this->service()->login('budi@contoh.test', 'Rahasia!2026', false);

        $this->assertTrue($loggedIn->is($user));
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertSame('2026-06-10 08:00:00', $user->fresh()->last_login_at->toDateTimeString());
    }

    public function test_wrong_password_unknown_email_and_inactive_account_are_refused(): void
    {
        User::factory()->create(['email' => 'aktif@contoh.test', 'password' => 'Rahasia!2026']);
        User::factory()->inactive()->create(['email' => 'nonaktif@contoh.test', 'password' => 'Rahasia!2026']);

        foreach ([['aktif@contoh.test', 'salah', __('auth.failed')], ['tidakada@contoh.test', 'Rahasia!2026', __('auth.failed')], ['nonaktif@contoh.test', 'Rahasia!2026', __('auth.inactive')]] as [$email, $password, $message]) {
            try {
                $this->service()->login($email, $password, false);
                $this->fail("Login of {$email} must fail.");
            } catch (BusinessRuleException $exception) {
                $this->assertSame(['email' => [$message]], $exception->errors());
            }
        }

        $this->assertGuest('web');
    }

    /**
     * @return array<string, array{?string, ?string, string}>
     */
    public static function redirectCases(): array
    {
        return [
            'requested dashboard page' => ['/dashboard/ternak?status=booked', null, '/dashboard/ternak?status=booked'],
            'intended url on this site' => [null, 'http://localhost/dashboard/qr', '/dashboard/qr'],
            'other site is ignored' => ['https://evil.example/dashboard', 'https://evil.example/dashboard', '/dashboard'],
            'protocol relative' => ['//evil.example/dashboard', null, '/dashboard'],
            'backslash trick' => ['/dashboard\\..\\evil', null, '/dashboard'],
            'public page' => ['/sapi', null, '/dashboard'],
            'login page loop' => ['/dashboard/masuk', null, '/dashboard'],
            'look-alike prefix' => ['/dashboardx', null, '/dashboard'],
            'nothing given' => [null, null, '/dashboard'],
        ];
    }

    #[DataProvider('redirectCases')]
    public function test_redirect_target_only_allows_dashboard_paths_on_this_site(?string $requested, ?string $intended, string $expected): void
    {
        config(['app.url' => 'http://localhost']);

        $this->assertSame($expected, $this->service()->redirectTarget($requested, $intended));
    }

    public function test_update_profile_trims_lowercases_and_normalizes_the_phone(): void
    {
        $user = User::factory()->create();

        $updated = $this->service()->updateProfile($user, ['name' => '  Budi  ', 'email' => ' Budi@Contoh.TEST ', 'phone' => '+62 812-3456 (78)']);

        $this->assertSame('Budi', $updated->name);
        $this->assertSame('budi@contoh.test', $updated->email);
        $this->assertSame('+62812345678', $updated->phone);
        $this->assertNull($this->service()->updateProfile($user, ['name' => 'Budi', 'email' => 'budi@contoh.test', 'phone' => '  '])->phone);
    }

    public function test_change_password_hashes_it_and_keeps_only_the_current_session(): void
    {
        $user = User::factory()->create(['remember_token' => 'lama']);

        $this->service()->changePassword($user, 'BaruSekali!2026');

        $this->assertTrue(Hash::check('BaruSekali!2026', $user->fresh()->password));
        $this->assertNotSame('lama', $user->fresh()->remember_token);
    }

    public function test_permissions_of_owner_are_all_and_of_worker_only_granted_ones(): void
    {
        $owner = User::factory()->owner()->create();
        $worker = User::factory()->worker()->create();

        $this->assertSame(PermissionKey::values(), $this->service()->permissionsOf($owner));
        $workerPermissions = $this->service()->permissionsOf($worker);
        $this->assertContains(PermissionKey::WeightsCreate->value, $workerPermissions);
        $this->assertNotContains(PermissionKey::SalesCreate->value, $workerPermissions);
    }

    public function test_logout_signs_out_the_web_guard(): void
    {
        Auth::guard('web')->login(User::factory()->create());

        $this->service()->logout();

        $this->assertGuest('web');
    }
}
