<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InactiveUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_deactivated_user_with_a_session_is_signed_out_on_the_next_page(): void
    {
        $user = User::factory()->worker()->inactive()->create();

        $this->actingAs($user)->get('/dashboard/profil')
            ->assertRedirect('/dashboard/masuk')
            ->assertSessionHas('status', 'Akun Anda sudah dinonaktifkan. Hubungi pemilik peternakan.')
            ->assertSessionHas('status_tone', 'warn');

        $this->assertGuest();
    }

    public function test_deactivated_user_gets_401_from_the_api(): void
    {
        $user = User::factory()->worker()->inactive()->create();

        $this->actingAs($user)->getJson('/api/v1/me')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Akun Anda sudah dinonaktifkan. Hubungi pemilik peternakan.');
    }

    public function test_active_user_is_left_alone(): void
    {
        $this->actingAs(User::factory()->worker()->create())->getJson('/api/v1/me')->assertOk();
    }
}
