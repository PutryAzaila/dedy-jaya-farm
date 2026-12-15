<?php

namespace Tests\Feature\Public;

use App\Models\Animal;
use App\Models\Breed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * The old /katalog and /cari pages are gone: they redirect to the species catalogs.
 */
class LegacyCatalogRedirectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Breed::factory()->cow()->create(['name' => 'Limousin', 'slug' => 'limousin', 'aliases' => ['limo', 'limosin']]);
        Breed::factory()->goat()->create(['name' => 'Peranakan Etawa', 'slug' => 'peranakan-etawa', 'aliases' => ['pe', 'etawa']]);
    }

    public function test_catalog_redirects_permanently_to_the_cow_page(): void
    {
        $this->get('/katalog')->assertMovedPermanently()->assertRedirect(url('/sapi'));
    }

    public function test_catalog_with_goat_species_redirects_to_the_goat_page(): void
    {
        $this->get('/katalog?species=goat')->assertMovedPermanently()->assertRedirect(url('/kambing'));
        $this->get('/katalog?species=kambing')->assertMovedPermanently()->assertRedirect(url('/kambing'));
    }

    public function test_catalog_redirect_keeps_the_other_filters(): void
    {
        $this->get('/katalog?species=cow&qurban=1&gender=jantan')
            ->assertMovedPermanently()
            ->assertRedirect(url('/sapi').'?qurban=1&gender=jantan');
    }

    public function test_search_redirects_to_the_species_named_in_the_query(): void
    {
        $this->get('/cari?q=kambing+jantan')->assertMovedPermanently()->assertRedirect(url('/kambing').'?q=kambing%20jantan');
        $this->get('/cari?q=sapi')->assertMovedPermanently()->assertRedirect(url('/sapi').'?q=sapi');
    }

    public function test_breed_alias_implies_the_species(): void
    {
        $this->get('/cari?q=pe')->assertMovedPermanently()->assertRedirect(url('/kambing').'?q=pe');
        $this->get('/cari?q=limosin')->assertMovedPermanently()->assertRedirect(url('/sapi').'?q=limosin');
    }

    public function test_ambiguous_query_goes_to_the_species_with_more_matches_temporarily(): void
    {
        Animal::factory()->goat()->create(['name' => 'Melati']);

        $this->get('/cari?q=melati')->assertFound()->assertRedirect(url('/kambing').'?q=melati');
    }

    public function test_ambiguous_query_without_matches_defaults_to_cows(): void
    {
        $this->get('/cari?q=apa+saja')->assertFound()->assertRedirect(url('/sapi').'?q=apa%20saja');
    }

    public function test_empty_or_malformed_search_goes_to_the_cow_page(): void
    {
        $this->get('/cari')->assertMovedPermanently()->assertRedirect(url('/sapi'));
        $this->get('/cari?q[]=sapi')->assertMovedPermanently()->assertRedirect(url('/sapi'));
    }
}
