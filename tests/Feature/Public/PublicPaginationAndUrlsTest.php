<?php

namespace Tests\Feature\Public;

use App\Models\Animal;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPaginationAndUrlsTest extends TestCase
{
    use RefreshDatabase;

    public function test_second_catalog_page_is_canonical_to_itself_with_prev_and_next_links(): void
    {
        Animal::factory()->goat()->count(30)->create();

        $this->get('/kambing?page=2')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/kambing?page=2').'">', false)
            ->assertSee('<link rel="prev" href="'.url('/kambing').'">', false)
            ->assertSee('<link rel="next" href="'.url('/kambing?page=3').'">', false)
            ->assertSee('<meta name="robots" content="index, follow">', false);

        $this->get('/kambing?page=3')
            ->assertOk()
            ->assertSee('<link rel="prev" href="'.url('/kambing?page=2').'">', false)
            ->assertDontSee('rel="next"', false);
    }

    public function test_narrowed_catalog_has_no_prev_next_and_points_canonical_to_the_plain_page(): void
    {
        Animal::factory()->goat()->count(30)->create(['gender' => 'jantan']);

        $this->get('/kambing?gender=jantan&page=2')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/kambing').'">', false)
            ->assertDontSee('rel="prev"', false)
            ->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_mixed_case_public_paths_redirect_permanently_to_lowercase_keeping_the_query(): void
    {
        $this->get('/Sapi')->assertStatus(301)->assertRedirect('/sapi');
        $this->get('/KAMBING?page=2&q=jantan')->assertStatus(301)->assertRedirect('/kambing?page=2&q=jantan');
        $this->get('/Kontak')->assertStatus(301)->assertRedirect('/kontak');
        $this->get('/Terjual?page=2')->assertStatus(301)->assertRedirect('/terjual?page=2');
        $this->get('/Sapi/Sapi-Limousin-01')->assertStatus(301)->assertRedirect('/sapi/sapi-limousin-01');
    }

    public function test_lowercase_dashboard_api_and_unknown_paths_are_never_redirected(): void
    {
        $this->get('/sapi')->assertOk();
        $this->get('/Dashboard/masuk')->assertNotFound();
        $this->get('/dashboard/masuk')->assertOk();
        $this->getJson('/API/v1/animals')->assertNotFound();
        $this->get('/Robots.txt')->assertNotFound();
        $this->get('/Domba')->assertNotFound();
        $this->get('/sapi/slug-yang-tidak-ada')->assertNotFound();
    }

    public function test_trailing_slash_resolves_to_the_same_catalog(): void
    {
        $this->get('/sapi/')->assertOk()->assertSee('<link rel="canonical" href="'.url('/sapi').'">', false);
    }

    public function test_sold_gallery_paginates_with_a_crawlable_link_and_indexes_pages_with_results(): void
    {
        foreach (range(1, 14) as $day) {
            $animal = Animal::factory()->cow()->sold()->create(['is_published' => true]);
            Sale::query()->where('animal_id', $animal->id)->update(['sold_at' => now()->subDays($day)]);
        }

        $this->get('/terjual')
            ->assertOk()
            ->assertSee('href="'.url('/terjual?page=2').'"', false)
            ->assertSee('<meta name="robots" content="index, follow">', false);

        $this->get('/terjual?page=2')
            ->assertOk()
            ->assertSee('<meta name="robots" content="index, follow">', false)
            ->assertSee('<link rel="canonical" href="'.url('/terjual?page=2').'">', false)
            ->assertSee('<link rel="prev" href="'.url('/terjual').'">', false)
            ->assertDontSee('rel="next"', false);
    }

    public function test_sold_gallery_page_past_the_last_is_noindex_without_prev_next(): void
    {
        Animal::factory()->cow()->sold()->create(['is_published' => true]);

        $this->get('/terjual?page=99')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<link rel="canonical" href="'.url('/terjual').'">', false)
            ->assertDontSee('rel="prev"', false)
            ->assertDontSee('rel="next"', false);
    }

    public function test_catalog_page_past_the_last_is_noindex_with_the_plain_canonical_and_no_prev_next(): void
    {
        Animal::factory()->goat()->count(3)->create();

        $this->get('/kambing?page=2')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<link rel="canonical" href="'.url('/kambing').'">', false)
            ->assertDontSee('rel="prev"', false)
            ->assertDontSee('rel="next"', false);
    }
}
