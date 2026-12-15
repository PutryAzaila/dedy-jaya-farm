<?php

namespace Tests\Feature\Records;

use App\Enums\PermissionKey;
use App\Models\Animal;

class RecordsPagesTest extends RecordsTestCase
{
    public function test_guests_are_sent_to_login(): void
    {
        foreach (['/dashboard/kesehatan', '/dashboard/catat/timbang', '/dashboard/catat/kesehatan'] as $url) {
            $this->get($url)->assertRedirect();
        }
    }

    public function test_worker_opens_the_health_overview(): void
    {
        $this->actingAs($this->worker())
            ->get(route('dashboard.health.index'))
            ->assertOk()
            ->assertSee('data-page="dashboard/records/health-overview"', false)
            ->assertSee('Kesehatan &amp; Jadwal', false)
            ->assertSee('Terlambat')
            ->assertSee('Hari ini')
            ->assertSee('aria-busy', false);
    }

    public function test_worker_opens_the_quick_weigh_page_with_a_preselected_animal(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs($this->worker())
            ->get(route('dashboard.records.weigh', ['ternak' => $animal->id]))
            ->assertOk()
            ->assertSee('data-page="dashboard/records/weigh"', false)
            ->assertSee('Catat timbang')
            ->assertSee('"preselectId":'.$animal->id, false);
    }

    public function test_worker_opens_the_quick_health_page(): void
    {
        $this->actingAs($this->worker())
            ->get(route('dashboard.records.health', ['jadwal' => 1]))
            ->assertOk()
            ->assertSee('data-page="dashboard/records/health"', false)
            ->assertSee('"mode":"scheduled"', false);
    }

    public function test_invalid_preselect_is_ignored(): void
    {
        $this->actingAs($this->worker())
            ->get(route('dashboard.records.weigh', ['ternak' => 'abc']))
            ->assertOk()
            ->assertSee('"preselectId":null', false);
    }

    public function test_staff_without_record_permissions_are_refused(): void
    {
        $viewer = $this->userWith(PermissionKey::HomeView, PermissionKey::AnimalsView);

        $this->actingAs($viewer)->get(route('dashboard.health.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('dashboard.records.weigh'))->assertForbidden();
        $this->actingAs($viewer)->get(route('dashboard.records.health'))->assertForbidden();
    }

    public function test_animal_detail_tab_partials_render_their_mount_points(): void
    {
        $animal = Animal::factory()->goat()->create();
        $this->actingAs($this->worker());

        $weights = view('pages.dashboard.animals.tabs.weights', ['animal' => $animal])->render();
        $this->assertStringContainsString('animalWeightsTab', $weights);
        $this->assertStringContainsString('"animalId":'.$animal->id, $weights);
        $this->assertStringContainsString('"maxWeightKg":500', $weights);

        $health = view('pages.dashboard.animals.tabs.health', ['animal' => $animal])->render();
        $this->assertStringContainsString('animalHealthTab', $health);
        $this->assertStringContainsString('"animalId":'.$animal->id, $health);
    }
}
