<?php

namespace Tests\Feature\Animals;

use App\Enums\AnimalStatus;
use App\Models\Animal;
use App\Models\Permission;
use App\Models\QrTag;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Bulk actions on the "Ternak" list and in "Sampah": show/hide on the website, move to trash
 * and restore. Every item follows the single-item rules; refused items are reported as skipped.
 */
class AnimalBulkActionsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_owner_hides_several_animals_from_the_website(): void
    {
        $animals = Animal::factory()->cow()->available()->count(3)->create(['is_published' => true]);

        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals/bulk/publish', ['ids' => $animals->pluck('id')->all(), 'is_published' => false])
            ->assertOk()
            ->assertJsonPath('data.processed_count', 3)
            ->assertJsonPath('data.skipped_count', 0)
            ->assertJsonCount(3, 'data.processed')
            ->assertJsonStructure(['data' => ['processed' => [['id', 'label']], 'skipped'], 'message'])
            ->assertJsonPath('message', '3 ternak disembunyikan dari website.');

        $this->assertSame(0, Animal::query()->where('is_published', true)->count());
    }

    public function test_publishing_skips_animals_that_are_already_shown_and_reports_why(): void
    {
        $hidden = Animal::factory()->cow()->available()->create(['is_published' => false]);
        $shown = Animal::factory()->goat()->available()->create(['is_published' => true, 'name' => 'Mamat']);

        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals/bulk/publish', ['ids' => [$hidden->id, $shown->id], 'is_published' => true])
            ->assertOk()
            ->assertJsonPath('data.processed.0.id', $hidden->id)
            ->assertJsonPath('data.skipped.0.id', $shown->id)
            ->assertJsonPath('data.skipped.0.label', $shown->fresh()->display_name.' ('.$shown->tag_number.')')
            ->assertJsonPath('data.skipped.0.reason', 'Sudah tampil di website.')
            ->assertJsonPath('message', '1 berhasil, 1 dilewati.');

        $this->assertTrue($hidden->fresh()->is_published);
    }

    public function test_publish_requires_a_choice_between_show_and_hide(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals/bulk/publish', ['ids' => [$animal->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_published');
    }

    public function test_trash_moves_free_animals_and_skips_booked_and_sold_ones(): void
    {
        $free = Animal::factory()->cow()->available()->withTag('Q050')->create();
        $booked = Animal::factory()->cow()->booked()->create();
        $sold = Animal::factory()->goat()->sold()->create();

        $response = $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals/bulk/trash', ['ids' => [$free->id, $booked->id, $sold->id]])
            ->assertOk()
            ->assertJsonPath('data.processed_count', 1)
            ->assertJsonPath('data.skipped_count', 2)
            ->assertJsonPath('message', '1 berhasil, 2 dilewati.');

        $skipped = collect($response->json('data.skipped'))->keyBy('id');
        $this->assertStringContainsString('sudah dipesan', $skipped[$booked->id]['reason']);
        $this->assertStringContainsString('sudah terjual', $skipped[$sold->id]['reason']);

        $this->assertSoftDeleted($free);
        $this->assertNotSoftDeleted($booked);
        $this->assertNotSoftDeleted($sold);
        $this->assertNull(QrTag::query()->where('code', 'Q050')->first()->openAssignment, 'QR is released like the single delete.');
    }

    public function test_trash_message_when_everything_succeeds(): void
    {
        $animals = Animal::factory()->cow()->available()->count(2)->create();

        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals/bulk/trash', ['ids' => $animals->pluck('id')->all()])
            ->assertOk()
            ->assertJsonPath('message', '2 ternak dipindahkan ke Sampah. Anda masih bisa memulihkannya.');
    }

    public function test_trash_rejects_animals_already_in_the_trash(): void
    {
        $trashed = tap(Animal::factory()->cow()->create())->delete();

        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals/bulk/trash', ['ids' => [$trashed->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ids');
    }

    public function test_restore_brings_back_trashed_animals_and_reattaches_their_qr(): void
    {
        $animal = Animal::factory()->cow()->available()->withTag('Q077')->create();
        $other = Animal::factory()->goat()->available()->create();
        $this->actingAs(User::factory()->owner()->create());
        $this->postJson('/api/v1/animals/bulk/trash', ['ids' => [$animal->id, $other->id]])->assertOk();

        $this->postJson('/api/v1/animals/trash/bulk-restore', ['ids' => [$animal->id, $other->id]])
            ->assertOk()
            ->assertJsonPath('data.processed_count', 2)
            ->assertJsonPath('message', '2 ternak dipulihkan dari Sampah.');

        $this->assertNotSoftDeleted($animal);
        $this->assertNotSoftDeleted($other);
        $this->assertSame($animal->id, QrTag::query()->where('code', 'Q077')->first()->openAssignment?->animal_id);
    }

    public function test_restore_only_accepts_animals_that_are_in_the_trash(): void
    {
        $alive = Animal::factory()->cow()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals/trash/bulk-restore', ['ids' => [$alive->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ids');
    }

    /**
     * @return array<string, array{0: string, 1: array<string, mixed>}>
     */
    public static function endpoints(): array
    {
        return [
            'publish' => ['/api/v1/animals/bulk/publish', ['is_published' => true]],
            'trash' => ['/api/v1/animals/bulk/trash', []],
            'restore' => ['/api/v1/animals/trash/bulk-restore', []],
        ];
    }

    /**
     * @return array<string, array{0: mixed, 1: string}>
     */
    public static function invalidIds(): array
    {
        return [
            'missing' => [null, 'ids'],
            'empty list' => [[], 'ids'],
            'not a list' => ['1,2', 'ids'],
            'text item' => [['abc'], 'ids.0'],
            'decimal item' => [[1.5], 'ids.0'],
            'duplicate' => [[1, 1], 'ids.0'],
            'over 100' => [range(1, 101), 'ids'],
            'unknown id' => [[999999], 'ids'],
        ];
    }

    #[DataProvider('invalidIds')]
    public function test_ids_are_validated(mixed $ids, string $errorKey): void
    {
        $this->actingAs(User::factory()->owner()->create());

        foreach (self::endpoints() as [$url, $extra]) {
            $this->postJson($url, array_filter(['ids' => $ids], fn (mixed $value): bool => $value !== null) + $extra)
                ->assertUnprocessable()
                ->assertJsonValidationErrors($errorKey);
        }
    }

    public function test_validation_messages_are_in_indonesian(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals/bulk/trash', ['ids' => []])
            ->assertJsonPath('errors.ids.0', 'Pilih minimal satu ternak.');

        $this->postJson('/api/v1/animals/bulk/trash', ['ids' => range(1, 101)])
            ->assertJsonPath('errors.ids.0', 'Paling banyak 100 ternak sekaligus. Kurangi pilihannya.');
    }

    #[DataProvider('endpoints')]
    public function test_guest_gets_401(string $url, array $extra): void
    {
        $this->postJson($url, ['ids' => [1]] + $extra)->assertUnauthorized();
    }

    public function test_each_endpoint_needs_its_own_permission(): void
    {
        $animal = Animal::factory()->cow()->available()->create();
        $trashed = tap(Animal::factory()->cow()->create())->delete();

        $cases = [
            ['/api/v1/animals/bulk/publish', ['ids' => [$animal->id], 'is_published' => false], 'dashboard:animals:publish'],
            ['/api/v1/animals/bulk/trash', ['ids' => [$animal->id]], 'dashboard:animals:delete'],
            ['/api/v1/animals/trash/bulk-restore', ['ids' => [$trashed->id]], 'dashboard:animals:restore'],
        ];

        foreach ($cases as [$url, $payload, $permission]) {
            $everythingElse = array_values(array_diff(Permission::query()->pluck('slug')->all(), [$permission]));

            $this->actingAs($this->userWith(...$everythingElse))->postJson($url, $payload)->assertForbidden();
            $this->actingAs(User::factory()->worker()->create())->postJson($url, $payload)->assertForbidden();
        }

        foreach ($cases as [$url, $payload, $permission]) {
            $this->actingAs($this->userWith($permission))->postJson($url, $payload)->assertOk();
        }

        $this->assertNotSoftDeleted($trashed);
        $this->assertSoftDeleted($animal);
    }

    public function test_archived_animal_can_be_trashed_like_the_single_action(): void
    {
        $archived = Animal::factory()->cow()->archived()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals/bulk/trash', ['ids' => [$archived->id]])
            ->assertOk()
            ->assertJsonPath('data.processed.0.id', $archived->id);

        $this->assertSame(AnimalStatus::Archived, Animal::withTrashed()->find($archived->id)->status);
    }

    private function userWith(string ...$slugs): User
    {
        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::query()->whereIn('slug', $slugs)->pluck('id'));
        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user;
    }
}
