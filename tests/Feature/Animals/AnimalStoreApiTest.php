<?php

namespace Tests\Feature\Animals;

use App\Enums\AnimalStatus;
use App\Models\Animal;
use App\Models\Breed;
use App\Models\User;
use App\Models\WeightRecord;
use App\Repositories\Contracts\AdminAnimalRepository;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AnimalStoreApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function cowPayload(array $overrides = []): array
    {
        return array_merge([
            'species' => 'cow',
            'tag_number' => 'DJF-1001',
            'name' => 'Bima',
            'breed_id' => Breed::factory()->cow()->create()->id,
            'gender' => 'jantan',
            'birth_date' => now()->subYears(2)->subMonth()->toDateString(),
            'birth_date_is_estimate' => true,
            'arrived_at' => now()->subMonth()->toDateString(),
            'coat_color' => 'Cokelat',
            'price_min' => 25_000_000,
            'price_max' => 30_000_000,
            'description' => 'Sapi sehat dan jinak.',
            'is_published' => true,
            'initial_weight_kg' => 350.5,
            'details' => ['body_condition_score' => 3, 'is_nose_roped' => true],
        ], $overrides);
    }

    public function test_guest_gets_401(): void
    {
        $this->postJson('/api/v1/animals', [])->assertUnauthorized()->assertExactJson(['message' => 'Silakan masuk terlebih dahulu.']);

        $this->assertDatabaseCount('animals', 0);
    }

    public function test_worker_cannot_create_animals(): void
    {
        $this->actingAs(User::factory()->worker()->create())
            ->postJson('/api/v1/animals', $this->cowPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('animals', 0);
    }

    public function test_owner_creates_a_cow_with_subtype_and_initial_weight(): void
    {
        $user = User::factory()->owner()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/v1/animals', $this->cowPayload())
            ->assertCreated()
            ->assertJsonPath('data.tag_number', 'DJF-1001')
            ->assertJsonPath('data.status.value', 'available')
            ->assertJsonPath('data.species.value', 'cow')
            ->assertJsonPath('data.details.body_condition_score', 3)
            ->assertJsonPath('data.details.is_nose_roped', true)
            ->assertJsonPath('data.current_weight_kg', 350.5)
            ->assertJsonPath('data.is_qurban_eligible', true)
            ->assertJsonPath('message', 'Sapi Bima (DJF-1001) berhasil ditambahkan.');

        $animal = Animal::query()->findOrFail($response->json('data.id'));
        $this->assertSame('bima-djf-1001', $animal->slug);
        $this->assertDatabaseHas('cows', ['animal_id' => $animal->id, 'body_condition_score' => 3, 'is_nose_roped' => true]);
        $this->assertDatabaseMissing('goats', ['animal_id' => $animal->id]);

        $record = WeightRecord::query()->where('animal_id', $animal->id)->sole();
        $this->assertSame('Berat awal saat registrasi.', $record->note);
        $this->assertSame($animal->arrived_at->toDateString(), $record->weighed_at->toDateString());
        $this->assertSame($user->id, $record->created_by);
    }

    public function test_status_is_always_available_even_if_sent(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals', $this->cowPayload(['status' => 'sold']))
            ->assertUnprocessable();

        $this->assertDatabaseCount('animals', 0);
    }

    public function test_goat_details_are_stored_in_goats_table(): void
    {
        $response = $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals', [
                'species' => 'goat',
                'tag_number' => 'djk-2001 ',
                'breed_id' => Breed::factory()->goat()->create()->id,
                'gender' => 'betina',
                'arrived_at' => now()->toDateString(),
                'details' => ['ear_type' => 'menggantung', 'is_lactating' => true],
            ])
            ->assertCreated()
            ->assertJsonPath('data.tag_number', 'DJK-2001')
            ->assertJsonPath('data.display_name', 'Kambing DJK-2001')
            ->assertJsonPath('data.details.ear_type.value', 'menggantung')
            ->assertJsonPath('data.current_weight_kg', null);

        $this->assertDatabaseHas('goats', ['animal_id' => $response->json('data.id'), 'ear_type' => 'menggantung', 'is_lactating' => true]);
        $this->assertDatabaseCount('weight_records', 0);
    }

    public function test_subtype_row_is_created_even_without_details(): void
    {
        $response = $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals', $this->cowPayload(['details' => null, 'initial_weight_kg' => null]))
            ->assertCreated();

        $this->assertDatabaseHas('cows', ['animal_id' => $response->json('data.id'), 'is_nose_roped' => false]);
    }

    public function test_single_price_is_used_for_both_min_and_max(): void
    {
        $response = $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals', $this->cowPayload(['price_min' => 27_000_000, 'price_max' => null]))
            ->assertCreated()
            ->assertJsonPath('data.price_range_label', 'Rp 27.000.000');

        $this->assertDatabaseHas('animals', ['id' => $response->json('data.id'), 'price_min' => 27_000_000, 'price_max' => 27_000_000]);
    }

    public function test_goat_fields_are_rejected_for_a_cow(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals', $this->cowPayload(['details' => ['ear_type' => 'tegak']]))
            ->assertUnprocessable();
    }

    public function test_male_goat_cannot_be_lactating(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals', [
                'species' => 'goat',
                'tag_number' => 'DJK-2002',
                'breed_id' => Breed::factory()->goat()->create()->id,
                'gender' => 'jantan',
                'arrived_at' => now()->toDateString(),
                'details' => ['is_lactating' => true],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['details.is_lactating' => 'Kambing jantan tidak bisa sedang menyusui.']);
    }

    public function test_breed_must_belong_to_the_same_species(): void
    {
        $goatBreed = Breed::factory()->goat()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals', $this->cowPayload(['breed_id' => $goatBreed->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['breed_id' => 'Pilih ras yang sesuai dengan jenis ternak.']);
    }

    public function test_tag_number_must_be_unique_including_trashed_animals(): void
    {
        $existing = Animal::factory()->cow()->create(['tag_number' => 'DJF-1001']);
        $existing->delete();

        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals', $this->cowPayload(['tag_number' => 'djf-1001']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tag_number' => 'Nomor ternak ini sudah dipakai. Gunakan nomor lain.']);
    }

    public function test_same_tag_saved_twice_at_the_same_moment_gets_a_friendly_422(): void
    {
        $this->mock(AdminAnimalRepository::class, function (MockInterface $repository): void {
            $repository->shouldReceive('create')->andThrow(new UniqueConstraintViolationException(
                'sqlite', 'insert into "animals" ...', [], new \Exception('UNIQUE constraint failed: animals.tag_number'),
            ));
        });

        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals', $this->cowPayload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tag_number' => 'Nomor ternak ini sudah dipakai. Gunakan nomor lain.']);
    }

    public function test_initial_weight_respects_species_maximum(): void
    {
        $user = User::factory()->owner()->create();

        $this->actingAs($user)
            ->postJson('/api/v1/animals', $this->cowPayload(['initial_weight_kg' => 2001]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['initial_weight_kg' => 'Berat sapi paling banyak 2000 kg.']);

        $this->actingAs($user)
            ->postJson('/api/v1/animals', [
                'species' => 'goat',
                'tag_number' => 'DJK-1',
                'breed_id' => Breed::factory()->goat()->create()->id,
                'gender' => 'jantan',
                'arrived_at' => now()->toDateString(),
                'initial_weight_kg' => 501,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['initial_weight_kg' => 'Berat kambing paling banyak 500 kg.']);
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidPayloadProvider(): array
    {
        return [
            'species required' => [['species' => null], 'species', 'Pilih jenis ternak (sapi atau kambing).'],
            'species unknown' => [['species' => 'domba'], 'species', 'Pilih jenis ternak (sapi atau kambing).'],
            'tag required' => [['tag_number' => ''], 'tag_number', 'Nomor ternak wajib diisi.'],
            'tag too long' => [['tag_number' => str_repeat('A', 81)], 'tag_number', 'Nomor ternak paling panjang 80 karakter.'],
            'name too long' => [['name' => str_repeat('a', 101)], 'name', 'Nama paling panjang 100 karakter.'],
            'breed required' => [['breed_id' => null], 'breed_id', 'Pilih ras ternak.'],
            'gender required' => [['gender' => null], 'gender', 'Pilih jenis kelamin.'],
            'gender invalid' => [['gender' => 'campur'], 'gender', 'Pilih jenis kelamin.'],
            'birth in future' => [['birth_date' => '2999-01-01'], 'birth_date', 'Tanggal lahir tidak boleh setelah hari ini.'],
            'arrived required' => [['arrived_at' => null], 'arrived_at', 'Tanggal masuk kandang wajib diisi.'],
            'arrived in future' => [['arrived_at' => '2999-01-01'], 'arrived_at', 'Tanggal masuk kandang tidak boleh setelah hari ini.'],
            'arrived before birth' => [['birth_date' => '2025-06-01', 'arrived_at' => '2025-01-01'], 'arrived_at', 'Tanggal masuk kandang tidak boleh sebelum tanggal lahir.'],
            'price negative' => [['price_min' => -1], 'price_min', 'Harga tidak boleh kurang dari 0.'],
            'price too big' => [['price_max' => 1_000_000_000_000], 'price_max', 'Harga terlalu besar.'],
            'price max below min' => [['price_min' => 30_000_000, 'price_max' => 20_000_000], 'price_max', 'Harga tertinggi tidak boleh lebih kecil dari harga terendah.'],
            'description too long' => [['description' => str_repeat('a', 5001)], 'description', 'Keterangan paling panjang 5000 karakter.'],
            'weight below 1' => [['initial_weight_kg' => 0], 'initial_weight_kg', 'Berat paling sedikit 1 kg.'],
            'bcs out of range' => [['details' => ['body_condition_score' => 6]], 'details.body_condition_score', 'Skor kondisi tubuh antara 1 sampai 5.'],
            'qurban override invalid' => [['qurban_override' => 'mungkin'], 'qurban_override', 'Pilihan qurban tidak valid.'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidPayloadProvider')]
    public function test_validation_messages_are_indonesian(array $overrides, string $field, string $message): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals', $this->cowPayload($overrides))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field => $message]);

        $this->assertDatabaseCount('animals', 0);
    }

    public function test_qurban_override_can_be_set_on_create(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals', $this->cowPayload(['birth_date' => now()->subMonths(6)->toDateString(), 'arrived_at' => now()->toDateString(), 'qurban_override' => true]))
            ->assertCreated()
            ->assertJsonPath('data.is_qurban_eligible', true)
            ->assertJsonPath('data.qurban_override', true);
    }

    public function test_unpublished_animal_can_be_created(): void
    {
        $response = $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/animals', $this->cowPayload(['is_published' => false]))
            ->assertCreated()
            ->assertJsonPath('data.is_published', false);

        $this->assertSame(AnimalStatus::Available, Animal::query()->find($response->json('data.id'))->status);
    }
}
