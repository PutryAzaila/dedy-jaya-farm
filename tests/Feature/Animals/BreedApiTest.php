<?php

namespace Tests\Feature\Animals;

use App\Models\Breed;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BreedApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_breeds_are_listed_per_species_in_order(): void
    {
        Breed::factory()->cow()->create(['name' => 'Limousin', 'sort_order' => 2]);
        Breed::factory()->cow()->create(['name' => 'Bali', 'sort_order' => 1]);
        Breed::factory()->goat()->create(['name' => 'Boer']);

        $this->actingAs($this->userWith('dashboard:animals:update'))
            ->getJson('/api/v1/breeds?species=cow')
            ->assertOk()
            ->assertJsonPath('data.*.name', ['Bali', 'Limousin'])
            ->assertJsonStructure(['data' => [['id', 'species', 'name', 'slug']]]);
    }

    public function test_breeds_are_filtered_by_typed_name_or_alias_with_best_match_first(): void
    {
        Breed::factory()->cow()->create(['name' => 'Limousin', 'slug' => 'limousin', 'sort_order' => 1]);
        Breed::factory()->cow()->create(['name' => 'Angus', 'slug' => 'angus', 'sort_order' => 3]);
        Breed::factory()->cow()->create(['name' => 'Brangus', 'slug' => 'brangus', 'sort_order' => 2]);
        Breed::factory()->cow()->create(['name' => 'Peranakan Ongole', 'slug' => 'peranakan-ongole', 'aliases' => ['po'], 'sort_order' => 4]);
        Breed::factory()->goat()->create(['name' => 'Anglo Nubian', 'slug' => 'anglo-nubian']);

        $worker = $this->userWith('dashboard:animals:update');

        $this->actingAs($worker)->getJson('/api/v1/breeds?species=cow&q=ANG')
            ->assertOk()
            ->assertJsonPath('data.*.name', ['Angus', 'Brangus']);

        $this->actingAs($worker)->getJson('/api/v1/breeds?species=cow&q=po')
            ->assertOk()
            ->assertJsonPath('data.*.name', ['Peranakan Ongole']);

        $this->actingAs($worker)->getJson('/api/v1/breeds?species=cow&q=50%25')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_species_filter_is_required(): void
    {
        $this->actingAs($this->userWith('dashboard:animals:update'))
            ->getJson('/api/v1/breeds')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('species');
    }

    public function test_guest_and_unpermitted_users_are_blocked(): void
    {
        $this->getJson('/api/v1/breeds?species=cow')->assertUnauthorized();
        $this->actingAs(User::factory()->create())->getJson('/api/v1/breeds?species=cow')->assertForbidden();
        $this->actingAs(User::factory()->worker()->create())->getJson('/api/v1/breeds?species=cow')->assertForbidden();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function breedLookupPermissions(): array
    {
        return [
            'breeds page' => ['dashboard:breeds:view'],
            'new animal form' => ['dashboard:animals:create'],
            'edit animal form' => ['dashboard:animals:update'],
        ];
    }

    #[DataProvider('breedLookupPermissions')]
    public function test_breed_lookup_is_open_to_the_breeds_page_and_the_animal_form(string $permission): void
    {
        Breed::factory()->cow()->create(['name' => 'Bali']);

        $this->actingAs($this->userWith($permission))->getJson('/api/v1/breeds?species=cow')
            ->assertOk()
            ->assertJsonPath('data.*.name', ['Bali']);
    }

    public function test_adding_a_breed_needs_the_breed_create_permission(): void
    {
        $this->actingAs($this->userWith('dashboard:animals:create', 'dashboard:animals:update'))
            ->postJson('/api/v1/breeds', ['species' => 'cow', 'name' => 'Madura'])
            ->assertForbidden();

        $this->actingAs($this->userWith('dashboard:breeds:create'))
            ->postJson('/api/v1/breeds', ['species' => 'cow', 'name' => 'Madura'])
            ->assertCreated();
    }

    private function userWith(string ...$slugs): User
    {
        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::query()->whereIn('slug', $slugs)->pluck('id'));
        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user;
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

        $this->assertDatabaseMissing('breeds', ['name' => 'Ras Baru']);
    }
}
