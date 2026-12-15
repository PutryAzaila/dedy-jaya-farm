<?php

namespace Tests\Feature\Qr;

use App\Models\Animal;
use App\Models\Permission;
use App\Models\QrScan;
use App\Models\QrTag;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * "Hapus terpilih" on /dashboard/qr: only tags that were never attached nor scanned are deleted;
 * the others are reported as skipped with the reason.
 */
class QrTagBulkDeleteApiTest extends TestCase
{
    use RefreshDatabase;

    private const string URL = '/api/v1/qr-tags/bulk-delete';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_deletes_unused_tags(): void
    {
        $tags = collect(['Q001', 'Q002'])->map(fn (string $code): QrTag => QrTag::factory()->create(['code' => $code]));

        $this->actingAs(User::factory()->owner()->create())
            ->postJson(self::URL, ['ids' => $tags->pluck('id')->all()])
            ->assertOk()
            ->assertJsonPath('data.processed_count', 2)
            ->assertJsonPath('data.processed.0.label', 'QR Q001')
            ->assertJsonPath('message', '2 QR sudah dihapus.');

        $this->assertSame(0, QrTag::query()->count());
    }

    public function test_tags_with_history_or_scans_are_skipped(): void
    {
        $unused = QrTag::factory()->create(['code' => 'Q010']);
        $assigned = QrTag::factory()->assigned(Animal::factory()->cow()->available()->create())->create(['code' => 'Q011']);
        $scanned = QrTag::factory()->create(['code' => 'Q012']);
        QrScan::factory()->create(['qr_tag_id' => $scanned->id, 'scanned_at' => now()->subDay()]);

        $response = $this->actingAs(User::factory()->owner()->create())
            ->postJson(self::URL, ['ids' => [$unused->id, $assigned->id, $scanned->id]])
            ->assertOk()
            ->assertJsonPath('data.processed.0.id', $unused->id)
            ->assertJsonPath('data.skipped_count', 2)
            ->assertJsonPath('data.skipped.0.label', 'QR Q011')
            ->assertJsonPath('message', '1 berhasil, 2 dilewati.');

        $this->assertStringContainsString('sudah pernah dipasang', $response->json('data.skipped.0.reason'));
        $this->assertStringContainsString('sudah pernah dipindai', $response->json('data.skipped.1.reason'));
        $this->assertModelMissing($unused);
        $this->assertModelExists($assigned);
        $this->assertModelExists($scanned);
    }

    /**
     * @return array<string, array{0: mixed, 1: string}>
     */
    public static function invalidIds(): array
    {
        return [
            'missing' => [null, 'ids'],
            'empty list' => [[], 'ids'],
            'text item' => [['Q001'], 'ids.0'],
            'duplicate' => [[3, 3], 'ids.0'],
            'over 100' => [range(1, 101), 'ids'],
            'unknown' => [[777777], 'ids'],
        ];
    }

    #[DataProvider('invalidIds')]
    public function test_ids_are_validated(mixed $ids, string $errorKey): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->postJson(self::URL, array_filter(['ids' => $ids], fn (mixed $value): bool => $value !== null))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($errorKey);
    }

    public function test_guest_gets_401(): void
    {
        $this->postJson(self::URL, ['ids' => [1]])->assertUnauthorized();
    }

    public function test_needs_the_qr_delete_permission(): void
    {
        $tag = QrTag::factory()->create();
        $everythingElse = array_values(array_diff(Permission::query()->pluck('slug')->all(), ['dashboard:qr:delete']));

        $this->actingAs($this->userWith(...$everythingElse))->postJson(self::URL, ['ids' => [$tag->id]])->assertForbidden();
        $this->actingAs(User::factory()->worker()->create())->postJson(self::URL, ['ids' => [$tag->id]])->assertForbidden();

        $this->actingAs($this->userWith('dashboard:qr:delete'))->postJson(self::URL, ['ids' => [$tag->id]])->assertOk();
        $this->assertModelMissing($tag);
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
