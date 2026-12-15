<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_form_signs_the_user_out_and_returns_to_the_login_page(): void
    {
        $this->actingAs(User::factory()->worker()->create())
            ->post('/dashboard/keluar')
            ->assertRedirect('/dashboard/masuk')
            ->assertSessionHas('status', 'Anda sudah keluar. Sampai jumpa lagi!');

        $this->assertGuest();
    }

    public function test_logout_route_is_named_logout(): void
    {
        $this->assertSame(url('/dashboard/keluar'), route('logout'));
    }

    public function test_guest_posting_logout_is_sent_to_login(): void
    {
        $this->post('/dashboard/keluar')->assertRedirect('/dashboard/masuk');
    }

    public function test_api_logout_signs_the_user_out(): void
    {
        $this->withHeader('Referer', config('app.url'))
            ->actingAs(User::factory()->worker()->create())
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Anda sudah keluar.');

        $this->assertGuest('web');
    }

    public function test_api_logout_requires_login(): void
    {
        $this->postJson('/api/v1/auth/logout')->assertUnauthorized()->assertExactJson(['message' => 'Silakan masuk terlebih dahulu.']);
    }
}
