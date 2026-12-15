<?php

namespace Tests\Feature\Services\Animals;

use App\Enums\AnimalStatus;
use App\Enums\ArchiveReason;
use App\Exceptions\BusinessRuleException;
use App\Models\Animal;
use App\Models\Breed;
use App\Models\User;
use App\Services\Animals\AnimalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class AnimalServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): AnimalService
    {
        return app(AnimalService::class);
    }

    private function messageOf(callable $callback): string
    {
        try {
            $callback();
        } catch (BusinessRuleException $exception) {
            return collect($exception->errors())->flatten()->implode(' ');
        }

        $this->fail('Expected a BusinessRuleException.');
    }

    public function test_create_fills_a_single_price_into_both_ends_and_records_the_initial_weight(): void
    {
        $owner = User::factory()->owner()->create();

        $animal = $this->service()->create([
            'species' => 'cow',
            'tag_number' => 'DJF-1',
            'breed_id' => Breed::factory()->cow()->create()->id,
            'gender' => 'jantan',
            'arrived_at' => now()->toDateString(),
            'price_min' => 20_000_000,
            'initial_weight_kg' => 310.5,
            'details' => ['body_condition_score' => 3],
        ], $owner);

        $this->assertSame(AnimalStatus::Available, $animal->status);
        $this->assertSame(20_000_000, $animal->price_min);
        $this->assertSame(20_000_000, $animal->price_max);
        $this->assertDatabaseHas('weight_records', ['animal_id' => $animal->id, 'created_by' => $owner->id, 'weight_kg' => 310.5]);
        $this->assertDatabaseHas('cows', ['animal_id' => $animal->id, 'body_condition_score' => 3]);
    }

    public function test_update_without_details_keeps_the_subtype_row(): void
    {
        $cow = Animal::factory()->cow()->create();
        $cow->cow()->update(['body_condition_score' => 4]);

        $this->service()->update($cow, ['name' => 'Baru']);

        $this->assertSame('Baru', $cow->fresh()->name);
        $this->assertDatabaseHas('cows', ['animal_id' => $cow->id, 'body_condition_score' => 4]);
    }

    public function test_update_to_a_used_tag_number_is_a_friendly_error(): void
    {
        Animal::factory()->cow()->create(['tag_number' => 'DJF-9']);
        $animal = Animal::factory()->cow()->create(['tag_number' => 'DJF-10']);

        $this->assertSame('Nomor ternak ini sudah dipakai. Gunakan nomor lain.', $this->messageOf(fn () => $this->service()->update($animal, ['tag_number' => 'DJF-9'])));
        $this->assertSame('DJF-10', $animal->fresh()->tag_number);
    }

    public function test_booked_and_sold_animals_cannot_be_trashed(): void
    {
        $booked = Animal::factory()->cow()->booked()->create();
        $sold = Animal::factory()->cow()->sold()->create();

        $this->assertStringContainsString('Batalkan booking-nya dulu', $this->messageOf(fn () => $this->service()->delete($booked)));
        $this->assertStringContainsString('catatan penjualan tetap utuh', $this->messageOf(fn () => $this->service()->delete($sold)));
        $this->assertNotSoftDeleted($booked);
        $this->assertNotSoftDeleted($sold);
    }

    public function test_trash_releases_the_qr_tag_and_restore_reattaches_it(): void
    {
        $animal = Animal::factory()->cow()->withTag('Q077')->create();

        $this->service()->delete($animal);
        $this->assertSoftDeleted($animal);
        $this->assertDatabaseHas('qr_tag_assignments', ['animal_id' => $animal->id]);
        $this->assertNull($animal->fresh()?->qrTag);

        $result = $this->service()->restore(Animal::withTrashed()->findOrFail($animal->id));

        $this->assertSame('Q077', $result['qr_code']);
        $this->assertNotSoftDeleted($animal);
    }

    public function test_restoring_an_animal_that_is_not_in_the_trash_is_404(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->service()->restore(Animal::factory()->cow()->create());
    }

    public function test_archiving_a_booked_animal_cancels_the_booking_and_remembers_the_previous_status(): void
    {
        $animal = Animal::factory()->cow()->booked()->create();
        $booking = $animal->activeBooking;
        $owner = User::factory()->owner()->create();

        $archived = $this->service()->archive($animal, ArchiveReason::Died, 'Sakit', $owner);

        $this->assertSame(AnimalStatus::Archived, $archived->status);
        $this->assertNotNull($booking->fresh()->cancelled_at);
        $this->assertStringStartsWith('Ternak diarsipkan:', $booking->fresh()->cancel_reason);
        $this->assertDatabaseHas('animal_archives', ['animal_id' => $animal->id, 'reason' => 'mati', 'note' => 'Sakit', 'previous_status' => 'booked', 'archived_by' => $owner->id, 'restored_at' => null]);
    }

    public function test_sold_or_already_archived_animals_cannot_be_archived(): void
    {
        $sold = Animal::factory()->cow()->sold()->create();
        $archived = Animal::factory()->cow()->archived()->create();

        $this->assertSame('Ternak yang sudah terjual tidak perlu diarsipkan.', $this->messageOf(fn () => $this->service()->archive($sold, ArchiveReason::Other, null, null)));
        $this->assertSame('Ternak ini sudah diarsipkan.', $this->messageOf(fn () => $this->service()->archive($archived, ArchiveReason::Other, null, null)));
        $this->assertSame(1, $archived->archives()->count());
    }

    public function test_unarchive_returns_the_animal_as_available_and_closes_the_archive(): void
    {
        $animal = Animal::factory()->cow()->archived(ArchiveReason::Slaughtered)->create();
        $owner = User::factory()->owner()->create();

        $restored = $this->service()->unarchive($animal, $owner);

        $this->assertSame(AnimalStatus::Available, $restored->status);
        $this->assertDatabaseMissing('animal_archives', ['animal_id' => $animal->id, 'restored_at' => null]);
        $this->assertSame('Ternak ini tidak sedang diarsipkan.', $this->messageOf(fn () => $this->service()->unarchive($restored, $owner)));
    }

    public function test_publish_and_qurban_override_are_saved(): void
    {
        $animal = Animal::factory()->goat()->create(['is_published' => true]);

        $this->assertFalse($this->service()->setPublished($animal, false)->is_published);
        $this->assertTrue($this->service()->setQurbanOverride($animal, true)->qurban_override);
        $this->assertNull($this->service()->setQurbanOverride($animal, null)->qurban_override);
    }
}
