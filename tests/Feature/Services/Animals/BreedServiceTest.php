<?php

namespace Tests\Feature\Services\Animals;

use App\Enums\Species;
use App\Exceptions\BusinessRuleException;
use App\Models\Animal;
use App\Models\Breed;
use App\Models\User;
use App\Services\Animals\BreedService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BreedServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): BreedService
    {
        return app(BreedService::class);
    }

    private function errorsOf(callable $callback): array
    {
        try {
            $callback();
        } catch (BusinessRuleException $exception) {
            return $exception->errors();
        }

        $this->fail('Expected a BusinessRuleException.');
    }

    public function test_find_or_create_returns_the_existing_breed_case_insensitively(): void
    {
        [$created, $wasCreated] = $this->service()->findOrCreate(Species::Cow, 'Limosin');
        [$found, $wasCreatedAgain] = $this->service()->findOrCreate(Species::Cow, 'limosin');

        $this->assertTrue($wasCreated);
        $this->assertFalse($wasCreatedAgain);
        $this->assertTrue($created->is($found));
        $this->assertDatabaseCount('breeds', 1);
    }

    public function test_the_same_name_may_exist_for_another_species(): void
    {
        [$cow] = $this->service()->findOrCreate(Species::Cow, 'Lokal');
        [$goat, $created] = $this->service()->findOrCreate(Species::Goat, 'Lokal');

        $this->assertTrue($created);
        $this->assertFalse($cow->is($goat));
    }

    public function test_create_strict_refuses_a_duplicate_name(): void
    {
        Breed::factory()->cow()->create(['name' => 'Bali']);

        $this->assertSame(['name' => ['Ras "Bali" sudah ada di daftar sapi.']], $this->errorsOf(fn () => $this->service()->createStrict(Species::Cow, 'BALI', [], null)));
        $this->assertDatabaseCount('breeds', 1);
    }

    public function test_alias_owned_by_another_breed_of_the_same_species_is_refused(): void
    {
        Breed::factory()->cow()->create(['name' => 'Limosin', 'aliases' => ['limo']]);

        $errors = $this->errorsOf(fn () => $this->service()->createStrict(Species::Cow, 'Limousin Cross', ['limo'], null));

        $this->assertSame(['aliases' => ['Nama lain "limo" sudah dipakai ras Limosin.']], $errors);
    }

    public function test_an_alias_may_be_shared_across_species(): void
    {
        Breed::factory()->cow()->create(['name' => 'Jawa', 'aliases' => ['lokal']]);

        $goat = $this->service()->createStrict(Species::Goat, 'Kacang', ['lokal'], 3);

        $this->assertSame(['lokal'], $goat->aliases);
        $this->assertSame(3, $goat->sort_order);
    }

    public function test_an_alias_equal_to_the_own_name_is_allowed(): void
    {
        $breed = $this->service()->createStrict(Species::Goat, 'Etawa', ['etawa', 'PE'], null);

        $this->assertSame(['etawa', 'PE'], $breed->aliases);
    }

    public function test_update_keeps_its_own_aliases_and_rejects_a_taken_name(): void
    {
        $breed = Breed::factory()->cow()->create(['name' => 'Simental', 'aliases' => ['simmental']]);
        Breed::factory()->cow()->create(['name' => 'Bali']);

        $updated = $this->service()->update($breed, 'Simmental', ['simmental', 'sim'], 2);
        $this->assertSame('Simmental', $updated->name);
        $this->assertSame(['simmental', 'sim'], $updated->aliases);

        $this->assertArrayHasKey('name', $this->errorsOf(fn () => $this->service()->update($breed->fresh(), 'bali', [], 2)));
        $this->assertSame('Simmental', $breed->fresh()->name);
    }

    public function test_delete_refuses_a_breed_in_use_and_reports_how_many_animals(): void
    {
        $breed = Breed::factory()->cow()->create(['name' => 'Bali']);
        Animal::factory()->cow()->count(2)->create(['breed_id' => $breed->id]);

        $this->assertSame(
            ['breed' => ['Ras "Bali" masih dipakai 2 ternak, jadi belum bisa dihapus. Ganti ras ternaknya dulu.']],
            $this->errorsOf(fn () => $this->service()->delete($breed)),
        );
        $this->assertModelExists($breed);
    }

    public function test_delete_removes_an_unused_breed(): void
    {
        $breed = Breed::factory()->goat()->create();

        $this->service()->delete($breed);

        $this->assertModelMissing($breed);
    }

    public function test_for_species_matches_names_and_aliases_of_that_species_only(): void
    {
        Breed::factory()->goat()->create(['name' => 'Peranakan Etawa', 'aliases' => ['pe']]);
        Breed::factory()->goat()->create(['name' => 'Kacang']);
        Breed::factory()->cow()->create(['name' => 'Peranakan Ongole', 'aliases' => ['po']]);

        $this->assertSame(['Peranakan Etawa'], $this->service()->forSpecies(Species::Goat, 'peranakan')->pluck('name')->all());
        $this->assertSame(['Peranakan Ongole'], $this->service()->forSpecies(Species::Cow, 'po')->pluck('name')->all());
        $this->assertCount(2, $this->service()->forSpecies(Species::Goat));
    }

    public function test_breed_api_trims_and_deduplicates_aliases_and_validates_sort_order(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->postJson('/api/v1/breeds', ['species' => 'cow', 'name' => '  Brahman  ', 'aliases' => ['  brahma ', 'Brahma', null, ''], 'sort_order' => 4, 'strict' => true])
            ->assertCreated();

        $breed = Breed::query()->where('name', 'Brahman')->sole();
        $this->assertSame(['brahma'], $breed->aliases);

        foreach (['x' => 'Urutan harus berupa angka.', '-1' => 'Urutan tidak boleh negatif.', '10000' => 'Urutan paling besar 9999.'] as $value => $message) {
            $this->actingAs($owner)
                ->putJson("/api/v1/breeds/{$breed->id}", ['name' => 'Brahman', 'aliases' => [], 'sort_order' => $value])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['sort_order' => $message]);
        }

        $this->assertSame(4, $breed->fresh()->sort_order);
    }

    public function test_unknown_breed_is_404_on_update_and_delete(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->putJson('/api/v1/breeds/99999', ['name' => 'X', 'aliases' => [], 'sort_order' => 1])->assertNotFound();
        $this->actingAs($owner)->deleteJson('/api/v1/breeds/99999')->assertNotFound();
    }
}
