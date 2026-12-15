<?php

namespace Tests\Feature\Animals;

use App\Models\Animal;
use App\Models\Breed;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Search\SearchVocabulary;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Breeds management page API (D4): list with usage, create, edit, delete only when unused.
 */
class BreedManagementApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    private function userWith(string ...$slugs): User
    {
        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::query()->whereIn('slug', $slugs)->pluck('id'));
        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user;
    }

    private function owner(): User
    {
        return User::factory()->owner()->create();
    }

    public function test_list_includes_aliases_sort_order_and_how_many_animals_use_the_breed(): void
    {
        $breed = Breed::factory()->cow()->create(['name' => 'Limousin', 'aliases' => ['limo'], 'sort_order' => 3]);
        Breed::factory()->cow()->create(['name' => 'Bali']);
        Animal::factory()->cow()->count(2)->create(['breed_id' => $breed->id]);
        Animal::factory()->cow()->create(['breed_id' => $breed->id])->delete();

        $response = $this->actingAs($this->userWith('dashboard:breeds:view'))
            ->getJson('/api/v1/breeds?species=cow&q=limo')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Limousin')
            ->assertJsonPath('data.0.aliases', ['limo'])
            ->assertJsonPath('data.0.sort_order', 3)
            ->assertJsonPath('data.0.animals_count', 3)
            ->assertJsonPath('data.0.can_delete', false);

        $this->assertSame($breed->id, $response->json('data.0.id'));
    }

    public function test_unused_breed_reports_it_can_be_deleted(): void
    {
        Breed::factory()->goat()->create(['name' => 'Boer']);

        $this->actingAs($this->owner())->getJson('/api/v1/breeds?species=goat')
            ->assertJsonPath('data.0.animals_count', 0)
            ->assertJsonPath('data.0.can_delete', true);
    }

    public function test_page_creates_a_breed_with_aliases_and_sort_order(): void
    {
        $this->actingAs($this->owner())
            ->postJson('/api/v1/breeds', [
                'species' => 'cow',
                'name' => ' Peranakan  Ongole ',
                'aliases' => [' PO ', 'ongole', 'po', ''],
                'sort_order' => 7,
                'strict' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Peranakan Ongole')
            ->assertJsonPath('data.slug', 'peranakan-ongole')
            ->assertJsonPath('data.aliases', ['po', 'ongole'])
            ->assertJsonPath('data.sort_order', 7);
    }

    public function test_strict_create_refuses_a_name_that_already_exists(): void
    {
        Breed::factory()->cow()->create(['name' => 'Limousin', 'slug' => 'limousin']);

        $this->actingAs($this->owner())
            ->postJson('/api/v1/breeds', ['species' => 'cow', 'name' => 'limousin', 'strict' => true])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name')
            ->assertJsonPath('errors.name.0', 'Ras "Limousin" sudah ada di daftar sapi.');

        $this->assertDatabaseCount('breeds', 1);
    }

    public function test_same_name_is_allowed_for_the_other_species(): void
    {
        Breed::factory()->cow()->create(['name' => 'Jawa', 'slug' => 'jawa']);

        $this->actingAs($this->owner())
            ->postJson('/api/v1/breeds', ['species' => 'goat', 'name' => 'Jawa', 'strict' => true])
            ->assertCreated();
    }

    public function test_alias_already_used_by_another_breed_of_the_species_is_rejected(): void
    {
        Breed::factory()->cow()->create(['name' => 'Peranakan Ongole', 'aliases' => ['po']]);

        $this->actingAs($this->owner())
            ->postJson('/api/v1/breeds', ['species' => 'cow', 'name' => 'Pasundan', 'aliases' => ['PO'], 'strict' => true])
            ->assertUnprocessable()
            ->assertJsonPath('errors.aliases.0', 'Nama lain "po" sudah dipakai ras Peranakan Ongole.');
    }

    public function test_alias_validation_limits(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)
            ->postJson('/api/v1/breeds', ['species' => 'cow', 'name' => 'Abc', 'aliases' => array_map(fn (int $i): string => "nama{$i}", range(1, 11)), 'strict' => true])
            ->assertJsonValidationErrors('aliases');

        $this->actingAs($owner)
            ->postJson('/api/v1/breeds', ['species' => 'cow', 'name' => 'Abc', 'aliases' => [str_repeat('a', 41)], 'strict' => true])
            ->assertJsonValidationErrors('aliases.0');

        $this->actingAs($owner)
            ->postJson('/api/v1/breeds', ['species' => 'cow', 'name' => 'Abc', 'sort_order' => -1, 'strict' => true])
            ->assertJsonValidationErrors('sort_order');
    }

    public function test_owner_edits_name_aliases_and_sort_order(): void
    {
        $breed = Breed::factory()->cow()->create(['name' => 'Limosin', 'slug' => 'limosin', 'aliases' => [], 'sort_order' => 1]);

        $this->actingAs($this->owner())
            ->putJson("/api/v1/breeds/{$breed->id}", ['name' => 'Limousin', 'aliases' => ['limo', 'Limosin'], 'sort_order' => 9])
            ->assertOk()
            ->assertJsonPath('data.name', 'Limousin')
            ->assertJsonPath('data.slug', 'limousin')
            ->assertJsonPath('data.aliases', ['limo', 'limosin'])
            ->assertJsonPath('data.sort_order', 9)
            ->assertJsonPath('message', 'Ras "Limousin" sudah disimpan.');

        $this->assertSame('limousin', $breed->fresh()->slug);
    }

    public function test_edit_can_keep_the_own_name_but_not_take_another_breeds_name(): void
    {
        $limousin = Breed::factory()->cow()->create(['name' => 'Limousin', 'slug' => 'limousin']);
        Breed::factory()->cow()->create(['name' => 'Angus', 'slug' => 'angus']);
        $owner = $this->owner();

        $this->actingAs($owner)->putJson("/api/v1/breeds/{$limousin->id}", ['name' => 'Limousin', 'aliases' => [], 'sort_order' => 2])->assertOk();

        $this->actingAs($owner)->putJson("/api/v1/breeds/{$limousin->id}", ['name' => 'ANGUS', 'aliases' => [], 'sort_order' => 2])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_unused_breed_is_deleted(): void
    {
        $breed = Breed::factory()->goat()->create(['name' => 'Boer']);

        $this->actingAs($this->owner())
            ->deleteJson("/api/v1/breeds/{$breed->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Ras "Boer" sudah dihapus.');

        $this->assertModelMissing($breed);
    }

    public function test_breed_in_use_cannot_be_deleted_and_answers_a_friendly_422(): void
    {
        $breed = Breed::factory()->cow()->create(['name' => 'Limousin']);
        Animal::factory()->cow()->count(2)->create(['breed_id' => $breed->id]);

        $this->actingAs($this->owner())
            ->deleteJson("/api/v1/breeds/{$breed->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Ras "Limousin" masih dipakai 2 ternak, jadi belum bisa dihapus. Ganti ras ternaknya dulu.');

        $this->assertModelExists($breed);
    }

    public function test_breed_used_only_by_a_trashed_animal_is_still_protected(): void
    {
        $breed = Breed::factory()->cow()->create();
        Animal::factory()->cow()->create(['breed_id' => $breed->id])->delete();

        $this->actingAs($this->owner())->deleteJson("/api/v1/breeds/{$breed->id}")->assertUnprocessable();

        $this->assertModelExists($breed);
    }

    public function test_each_action_needs_its_own_permission(): void
    {
        $breed = Breed::factory()->cow()->create();
        $viewer = $this->userWith('dashboard:breeds:view');

        $this->actingAs($viewer)->putJson("/api/v1/breeds/{$breed->id}", ['name' => 'Baru', 'aliases' => [], 'sort_order' => 1])->assertForbidden();
        $this->actingAs($viewer)->deleteJson("/api/v1/breeds/{$breed->id}")->assertForbidden();
        $this->actingAs($viewer)->postJson('/api/v1/breeds', ['species' => 'cow', 'name' => 'Baru'])->assertForbidden();

        $this->actingAs($this->userWith('dashboard:breeds:update'))->putJson("/api/v1/breeds/{$breed->id}", ['name' => 'Baru', 'aliases' => [], 'sort_order' => 1])->assertOk();
        $this->actingAs($this->userWith('dashboard:breeds:delete'))->deleteJson("/api/v1/breeds/{$breed->id}")->assertOk();
    }

    public function test_worker_cannot_manage_breeds(): void
    {
        $breed = Breed::factory()->cow()->create();
        $worker = User::factory()->worker()->create();

        $this->actingAs($worker)->putJson("/api/v1/breeds/{$breed->id}", ['name' => 'Baru', 'aliases' => [], 'sort_order' => 1])->assertForbidden();
        $this->actingAs($worker)->deleteJson("/api/v1/breeds/{$breed->id}")->assertForbidden();

        $this->assertModelExists($breed);
        $this->assertSame($breed->name, $breed->fresh()->name);
    }

    public function test_changing_a_breed_flushes_the_search_vocabulary_cache(): void
    {
        $breed = Breed::factory()->cow()->create(['name' => 'Limousin', 'aliases' => []]);
        $owner = $this->owner();

        $this->assertTrue(app(SearchVocabulary::class)->dictionary() !== null);
        $this->assertTrue(Cache::has(SearchVocabulary::CACHE_KEY));

        $this->actingAs($owner)->putJson("/api/v1/breeds/{$breed->id}", ['name' => 'Limousin', 'aliases' => ['limo'], 'sort_order' => 1])->assertOk();
        $this->assertFalse(Cache::has(SearchVocabulary::CACHE_KEY));

        app(SearchVocabulary::class)->dictionary();
        $this->actingAs($owner)->postJson('/api/v1/breeds', ['species' => 'cow', 'name' => 'Brahman', 'strict' => true])->assertCreated();
        $this->assertFalse(Cache::has(SearchVocabulary::CACHE_KEY));

        app(SearchVocabulary::class)->dictionary();
        $this->actingAs($owner)->deleteJson('/api/v1/breeds/'.Breed::query()->where('name', 'Brahman')->value('id'))->assertOk();
        $this->assertFalse(Cache::has(SearchVocabulary::CACHE_KEY));
    }
}
