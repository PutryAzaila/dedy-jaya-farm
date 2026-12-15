<?php

namespace Tests\Feature\Animals;

use App\Models\Breed;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BreedApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_breeds_are_listed_per_species_in_order(): void
    {
        Breed::factory()->cow()->create(['name' => 'Limousin', 'sort_order' => 2]);
        Breed::factory()->cow()->create(['name' => 'Bali', 'sort_order' => 1]);
        Breed::factory()->goat()->create(['name' => 'Boer']);

        $this->actingAs(User::factory()->worker()->create())
            ->getJson('/api/v1/breeds?species=cow')
            ->assertOk()
            ->assertJsonPath('data.*.name', ['Bali', 'Limousin'])
            ->assertJsonStructure(['data' => [['id', 'species', 'name', 'slug']]]);
    }

    public function test_species_filter_is_required(): void
    {
        $this->actingAs(User::factory()->worker()->create())
            ->getJson('/api/v1/breeds')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('species');
    }

    public function test_guest_and_unpermitted_users_are_blocked(): void
    {
        $this->getJson('/api/v1/breeds?species=cow')->assertUnauthorized();
        $this->actingAs(User::factory()->create())->getJson('/api/v1/breeds?species=cow')->assertForbidden();
    }

    public function test_owner_adds_a_new_breed(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/breeds', ['species' => 'goat', 'name' => '  Kambing Gembrong '])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Kambing Gembrong')
            ->assertJsonPath('data.slug', 'kambing-gembrong')
            ->assertJsonPath('message', 'Ras "Kambing Gembrong" sudah ditambahkan.');
    }

    public function test_adding_an_existing_breed_returns_the_existing_one(): void
    {
        $breed = Breed::factory()->cow()->create(['name' => 'Limousin', 'slug' => 'limousin']);

        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/breeds', ['species' => 'cow', 'name' => 'limousin'])
            ->assertOk()
            ->assertJsonPath('data.id', $breed->id);

        $this->assertDatabaseCount('breeds', 1);
    }

    public function test_same_name_can_exist_for_other_species(): void
    {
        Breed::factory()->cow()->create(['name' => 'Lokal', 'slug' => 'lokal']);

        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/breeds', ['species' => 'goat', 'name' => 'Lokal'])
            ->assertCreated();
    }

    public function test_breed_validation(): void
    {
        $user = User::factory()->owner()->create();

        $this->actingAs($user)->postJson('/api/v1/breeds', ['species' => 'cow', 'name' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors(['name' => 'Nama ras wajib diisi.']);
        $this->actingAs($user)->postJson('/api/v1/breeds', ['species' => 'cow', 'name' => str_repeat('a', 101)])
            ->assertUnprocessable()->assertJsonValidationErrors(['name' => 'Nama ras paling panjang 100 karakter.']);
    }

    public function test_breed_name_without_letters_or_digits_is_rejected(): void
    {
        $user = User::factory()->owner()->create();

        $this->actingAs($user)->postJson('/api/v1/breeds', ['species' => 'cow', 'name' => '!!!'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name' => 'Nama ras harus berisi huruf atau angka.']);
        $this->actingAs($user)->postJson('/api/v1/breeds', ['species' => 'cow', 'name' => '-- --'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');

        $this->assertDatabaseCount('breeds', 0);
    }

    public function test_worker_cannot_add_breeds(): void
    {
        $this->actingAs(User::factory()->worker()->create())
            ->postJson('/api/v1/breeds', ['species' => 'cow', 'name' => 'Ras Baru'])
            ->assertForbidden();
    }
}
