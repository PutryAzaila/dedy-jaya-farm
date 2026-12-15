<?php

namespace Tests\Feature\Qr;

use App\Models\Animal;
use App\Models\QrTag;
use App\Models\QrTagAssignment;
use App\Services\Qr\QrTagService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrTagServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_release_for_animal_closes_the_open_assignment(): void
    {
        $animal = Animal::factory()->available()->withTag('Q001')->create();

        $released = app(QrTagService::class)->releaseForAnimal($animal);

        $this->assertSame('Q001', $released?->code);
        $this->assertNull($animal->fresh()->qrTag);
        $this->assertNotNull(QrTagAssignment::query()->where('animal_id', $animal->id)->value('released_at'));
    }

    public function test_release_for_animal_without_tag_does_nothing(): void
    {
        $animal = Animal::factory()->available()->create();

        $this->assertNull(app(QrTagService::class)->releaseForAnimal($animal));
        $this->assertDatabaseCount('qr_tag_assignments', 0);
    }

    public function test_released_tag_can_be_reused_on_another_animal(): void
    {
        $service = app(QrTagService::class);
        $first = Animal::factory()->available()->withTag('Q001')->create();
        $second = Animal::factory()->available()->create();
        $tag = QrTag::query()->where('code', 'Q001')->sole();

        $service->releaseForAnimal($first);
        $service->assign($tag, $second);

        $this->assertSame($second->id, $tag->fresh()->openAssignment->animal_id);
        $this->assertSame(2, $tag->assignments()->count());
    }

    public function test_bulk_codes_skip_numbers_taken_by_custom_codes(): void
    {
        QrTag::factory()->create(['code' => 'Q002']);
        QrTag::factory()->create(['code' => 'KANDANG-A']);

        $tags = app(QrTagService::class)->createMany(2);

        $this->assertSame(['Q003', 'Q004'], $tags->pluck('code')->all());
    }
}
