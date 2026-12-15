<?php

namespace Tests\Unit\Data;

use App\Data\Search\SearchCriteria;
use App\Data\Search\SearchFilters;
use App\Enums\AnimalStatus;
use App\Enums\CatalogSort;
use App\Enums\Gender;
use App\Enums\SearchSort;
use App\Enums\Species;
use PHPUnit\Framework\TestCase;

class SearchFiltersTest extends TestCase
{
    public function test_lenient_parsing_keeps_valid_values_and_drops_invalid_ones(): void
    {
        $filters = SearchFilters::fromQuery([
            'breed' => ' limousin ', 'gender' => 'betina', 'weight_min' => '200', 'weight_max' => 'abc',
            'price_min' => '-5', 'price_max' => '30000000', 'age_min' => '12', 'age_max' => ['x'],
            'status' => 'sold', 'qurban' => '1', 'sort' => 'acak',
        ], Species::Cow);

        $this->assertSame(Species::Cow, $filters->species);
        $this->assertSame('limousin', $filters->breed);
        $this->assertSame(Gender::Female, $filters->gender);
        $this->assertSame(200.0, $filters->weightMin);
        $this->assertNull($filters->weightMax);
        $this->assertNull($filters->priceMin);
        $this->assertSame(30_000_000, $filters->priceMax);
        $this->assertSame(12, $filters->ageMin);
        $this->assertNull($filters->ageMax);
        $this->assertNull($filters->status);
        $this->assertTrue($filters->qurban);
        $this->assertNull($filters->sort);
    }

    public function test_species_accepts_value_or_url_prefix_unless_forced(): void
    {
        $this->assertSame(Species::Goat, SearchFilters::fromQuery(['species' => 'kambing'])->species);
        $this->assertSame(Species::Goat, SearchFilters::fromQuery(['species' => 'goat'])->species);
        $this->assertSame(Species::Cow, SearchFilters::fromQuery(['species' => 'goat'], Species::Cow)->species);
    }

    public function test_reversed_ranges_are_swapped(): void
    {
        $filters = SearchFilters::fromQuery(['price_min' => '30', 'price_max' => '10', 'age_min' => '24', 'age_max' => '12']);

        $this->assertSame([10, 30], [$filters->priceMin, $filters->priceMax]);
        $this->assertSame([12, 24], [$filters->ageMin, $filters->ageMax]);
    }

    public function test_is_filtered_ignores_species(): void
    {
        $this->assertFalse(SearchFilters::fromQuery([], Species::Cow)->isFiltered());
        $this->assertTrue(SearchFilters::fromQuery(['qurban' => '1'], Species::Cow)->isFiltered());
        $this->assertTrue(SearchFilters::fromQuery(['sort' => 'harga_terendah'], Species::Cow)->isFiltered());
    }

    public function test_to_query_leaves_out_empty_values_and_species(): void
    {
        $filters = SearchFilters::fromQuery(['gender' => 'jantan', 'qurban' => 'true', 'sort' => 'bobot_terberat', 'status' => 'booked'], Species::Cow);

        $this->assertSame(['gender' => 'jantan', 'status' => 'booked', 'qurban' => 1, 'sort' => 'bobot_terberat'], $filters->toQuery());
    }

    public function test_apply_overrides_parsed_criteria_only_where_set(): void
    {
        $parsed = new SearchCriteria(species: Species::Goat, breedIds: [4], gender: Gender::Male, priceMin: 1, priceMax: 2, sort: SearchSort::PriceDesc);
        $filters = new SearchFilters(species: Species::Cow, gender: Gender::Female, ageMin: 12, status: AnimalStatus::Booked, sort: CatalogSort::Lightest);

        $criteria = $filters->applyTo($parsed);

        $this->assertSame(Species::Cow, $criteria->species);
        $this->assertSame([4], $criteria->breedIds);
        $this->assertSame(Gender::Female, $criteria->gender);
        $this->assertSame([1, 2], [$criteria->priceMin, $criteria->priceMax]);
        $this->assertSame([12, null], [$criteria->ageMinMonths, $criteria->ageMaxMonths]);
        $this->assertSame([AnimalStatus::Booked], $criteria->statuses);
        $this->assertSame(SearchSort::WeightAsc, $criteria->sort);
    }

    public function test_explicit_breed_replaces_breeds_from_the_words(): void
    {
        $criteria = (new SearchFilters(breed: 'limousin'))->applyTo(new SearchCriteria(breedIds: [4]));

        $this->assertSame([], $criteria->breedIds);
        $this->assertSame('limousin', $criteria->breedSlug);
    }

    public function test_empty_filters_change_nothing(): void
    {
        $parsed = new SearchCriteria(species: Species::Goat, gender: Gender::Male, qurbanOnly: true);

        $this->assertEquals($parsed, (new SearchFilters)->applyTo($parsed));
    }

    public function test_overridden_roles_name_the_chips_to_hide(): void
    {
        $filters = new SearchFilters(species: Species::Cow, gender: Gender::Female, priceMax: 5, qurban: true, sort: CatalogSort::PriceLowest);

        $this->assertEqualsCanonicalizing(['species', 'gender', 'price', 'qurban', 'sort'], $filters->overriddenRoles());
    }
}
