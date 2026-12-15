<?php

namespace Tests\Feature\Database;

use App\Enums\Species;
use App\Models\Animal;
use App\Models\AnimalPhoto;
use App\Models\Booking;
use App\Models\Breed;
use App\Models\Buyer;
use App\Models\Cow;
use App\Models\HealthRecord;
use App\Models\QrScan;
use App\Models\QrTag;
use App\Models\QrTagAssignment;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use App\Models\WeightRecord;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_force_deleting_an_animal_removes_its_dependent_records(): void
    {
        $animal = Animal::factory()->cow()->withWeights(2)->create();
        HealthRecord::factory()->for($animal)->done()->create();
        AnimalPhoto::factory()->for($animal)->create();
        Booking::factory()->for($animal)->create();

        $animal->forceDelete();

        $this->assertDatabaseCount('cows', 0);
        $this->assertDatabaseCount('weight_records', 0);
        $this->assertDatabaseCount('health_records', 0);
        $this->assertDatabaseCount('animal_photos', 0);
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_soft_deleting_an_animal_keeps_its_history(): void
    {
        $animal = Animal::factory()->cow()->withWeights(2)->create();

        $animal->delete();

        $this->assertSoftDeleted($animal);
        $this->assertDatabaseCount('weight_records', 2);
        $this->assertSame(1, Cow::query()->count());
    }

    public function test_an_animal_can_have_only_one_sale(): void
    {
        $sale = Sale::factory()->create();

        $this->expectException(QueryException::class);

        Sale::factory()->create(['animal_id' => $sale->animal_id]);
    }

    public function test_an_animal_can_hold_only_one_qr_tag(): void
    {
        $animal = Animal::factory()->available()->withTag()->create();

        $this->expectException(QueryException::class);

        QrTagAssignment::factory()->create(['animal_id' => $animal->id]);
    }

    public function test_a_tag_can_hang_on_only_one_animal_at_a_time(): void
    {
        $tag = QrTag::factory()->assigned()->create();

        $this->expectException(QueryException::class);

        QrTagAssignment::factory()->for($tag, 'qrTag')->create();
    }

    public function test_released_assignments_allow_reusing_the_tag_and_retagging_the_animal(): void
    {
        $tag = QrTag::factory()->create();
        $first = Animal::factory()->available()->create();
        $second = Animal::factory()->available()->create();

        QrTagAssignment::factory()->for($tag, 'qrTag')->for($first)->released()->create();
        QrTagAssignment::factory()->for($tag, 'qrTag')->for($second)->released()->create();
        QrTagAssignment::factory()->for($tag, 'qrTag')->for($first)->create();
        QrTagAssignment::factory()->for(QrTag::factory(), 'qrTag')->for($second)->create();

        $this->assertTrue($tag->animal->is($first));
        $this->assertTrue($second->qrTag->isNot($tag));
        $this->assertDatabaseCount('qr_tag_assignments', 4);
    }

    public function test_many_tags_can_be_unassigned_at_once(): void
    {
        QrTag::factory()->count(3)->create();
        QrTag::factory()->assigned()->create();

        $this->assertSame(3, QrTag::query()->unassigned()->count());
        $this->assertSame(1, QrTag::query()->assigned()->count());
    }

    public function test_bookings_do_not_store_conversion_state(): void
    {
        $this->assertFalse(Schema::hasColumn('bookings', 'converted_to_sale_at'));
        $this->assertFalse(Schema::hasColumn('qr_tags', 'animal_id'));
    }

    public function test_qr_codes_are_unique(): void
    {
        QrTag::factory()->create(['code' => 'Q001']);

        $this->expectException(QueryException::class);

        QrTag::factory()->create(['code' => 'Q001']);
    }

    public function test_force_deleting_an_animal_releases_its_tag_but_keeps_scan_counts(): void
    {
        $tag = QrTag::factory()->assigned()->create();
        $animal = $tag->animal;
        QrScan::factory()->for($tag, 'qrTag')->create(['animal_id' => $animal->id]);

        $animal->forceDelete();

        $this->assertFalse($tag->fresh()->isAssigned());
        $this->assertDatabaseCount('qr_tag_assignments', 0);
        $this->assertDatabaseHas('qr_scans', ['qr_tag_id' => $tag->id, 'animal_id' => null]);
    }

    public function test_tag_numbers_are_unique(): void
    {
        Animal::factory()->create(['tag_number' => 'DJF-1']);

        $this->expectException(QueryException::class);

        Animal::factory()->create(['tag_number' => 'DJF-1']);
    }

    public function test_breed_slug_is_unique_per_species_only(): void
    {
        Breed::factory()->create(['species' => Species::Cow, 'name' => 'Lokal', 'slug' => 'lokal']);
        Breed::factory()->create(['species' => Species::Goat, 'name' => 'Lokal', 'slug' => 'lokal']);

        $this->expectException(QueryException::class);

        Breed::factory()->create(['species' => Species::Cow, 'name' => 'Lokal 2', 'slug' => 'lokal']);
    }

    public function test_a_breed_in_use_can_not_be_deleted(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->expectException(QueryException::class);

        DB::table('breeds')->where('id', $animal->breed_id)->delete();
    }

    public function test_buyer_whatsapp_numbers_are_unique(): void
    {
        Buyer::factory()->create(['whatsapp' => '081234567890']);

        $this->expectException(QueryException::class);

        Buyer::factory()->create(['whatsapp' => '+6281234567890']);
    }

    public function test_a_buyer_with_purchases_can_not_be_deleted(): void
    {
        $sale = Sale::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('buyers')->where('id', $sale->buyer_id)->delete();
    }

    public function test_deleting_a_user_keeps_records_they_created(): void
    {
        $user = User::factory()->create();
        $record = WeightRecord::factory()->create(['created_by' => $user->id]);
        $user->roles()->attach(Role::factory()->create());

        $user->delete();

        $this->assertNull($record->fresh()->created_by);
        $this->assertDatabaseCount('role_user', 0);
    }
}
