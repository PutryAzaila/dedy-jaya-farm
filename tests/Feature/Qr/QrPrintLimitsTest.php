<?php

namespace Tests\Feature\Qr;

use App\Models\QrTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrPrintLimitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_print_page_caps_the_number_of_labels(): void
    {
        $tags = QrTag::factory()->count(205)->create();
        $query = $tags->map(fn (QrTag $tag): string => 'ids[]='.$tag->id)->implode('&');

        $response = $this->actingAs(User::factory()->owner()->create())->get('/dashboard/qr/cetak?'.$query)->assertOk();

        $this->assertCount(200, $response->viewData('labels'));
    }

    public function test_duplicate_and_unknown_ids_are_ignored(): void
    {
        $tag = QrTag::factory()->create(['code' => 'Q010']);

        $response = $this->actingAs(User::factory()->owner()->create())
            ->get("/dashboard/qr/cetak?ids[]={$tag->id}&ids[]={$tag->id}&ids[]=999999&ids[]=-1&ids[]=abc")
            ->assertOk();

        $this->assertSame(['Q010'], $response->viewData('labels')->pluck('code')->all());
    }
}
