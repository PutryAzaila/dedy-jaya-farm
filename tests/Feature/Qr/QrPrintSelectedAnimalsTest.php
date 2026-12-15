<?php

namespace Tests\Feature\Qr;

use App\Models\Animal;
use App\Models\QrTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "Cetak QR terpilih" from the Ternak list opens the print page with ?ternak[]=<animal ids>:
 * the labels are the tags currently attached to those animals.
 */
class QrPrintSelectedAnimalsTest extends TestCase
{
    use RefreshDatabase;

    public function test_prints_the_tags_attached_to_the_selected_animals(): void
    {
        $first = Animal::factory()->cow()->available()->create(['name' => 'Jumbo']);
        $second = Animal::factory()->goat()->available()->create(['name' => 'Mamat']);
        $other = Animal::factory()->cow()->available()->create(['name' => 'Lain']);
        QrTag::factory()->assigned($first)->create(['code' => 'Q101']);
        QrTag::factory()->assigned($second)->create(['code' => 'Q102']);
        QrTag::factory()->assigned($other)->create(['code' => 'Q103']);

        $this->actingAs(User::factory()->owner()->create())
            ->get("/dashboard/qr/cetak?ternak[]={$second->id}&ternak[]={$first->id}")
            ->assertOk()
            ->assertSeeInOrder(['Q102', 'Q101'])
            ->assertSee('Jumbo')
            ->assertDontSee('Q103')
            ->assertDontSee('belum punya QR');
    }

    public function test_tells_how_many_selected_animals_have_no_qr_yet(): void
    {
        $tagged = Animal::factory()->cow()->available()->create();
        $untagged = Animal::factory()->cow()->available()->count(2)->create();
        QrTag::factory()->assigned($tagged)->create(['code' => 'Q201']);
        $query = collect([$tagged->id, ...$untagged->pluck('id')])->map(fn (int $id): string => "ternak[]={$id}")->implode('&');

        $this->actingAs(User::factory()->owner()->create())
            ->get("/dashboard/qr/cetak?{$query}")
            ->assertOk()
            ->assertSee('Q201')
            ->assertSee('2 ternak terpilih belum punya QR');
    }

    public function test_selection_without_any_tag_does_not_fall_back_to_every_tag(): void
    {
        $untagged = Animal::factory()->cow()->available()->create();
        QrTag::factory()->assigned()->create(['code' => 'Q301']);

        $this->actingAs(User::factory()->owner()->create())
            ->get("/dashboard/qr/cetak?ternak[]={$untagged->id}")
            ->assertOk()
            ->assertDontSee('Q301')
            ->assertSee('Ternak yang dipilih belum punya QR');
    }

    public function test_malformed_animal_ids_never_print_every_tag(): void
    {
        QrTag::factory()->assigned()->create(['code' => 'Q401']);

        $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/qr/cetak?ternak[]=abc&ternak[]=-1')
            ->assertOk()
            ->assertDontSee('Q401')
            ->assertSee('Ternak yang dipilih belum punya QR');
    }

    public function test_worker_without_print_permission_is_forbidden(): void
    {
        $animal = Animal::factory()->cow()->available()->create();

        $this->actingAs(User::factory()->worker()->create())
            ->get("/dashboard/qr/cetak?ternak[]={$animal->id}")
            ->assertForbidden();
    }
}
