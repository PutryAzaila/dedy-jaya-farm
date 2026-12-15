<?php

namespace Tests\Unit\Support;

use App\Enums\Species;
use App\Support\CatalogUrl;
use Tests\TestCase;

class CatalogUrlTest extends TestCase
{
    public function test_species_page_without_a_query_has_no_question_mark(): void
    {
        $this->assertSame(url('/sapi'), CatalogUrl::species(Species::Cow));
        $this->assertSame(url('/kambing'), CatalogUrl::species(Species::Goat, '   '));
    }

    public function test_query_is_trimmed_and_encoded_with_rfc3986(): void
    {
        $this->assertSame(url('/kambing').'?q=pe%20jantan%20%2B%2020jt', CatalogUrl::species(Species::Goat, '  pe jantan + 20jt '));
    }

    public function test_extra_params_are_kept_and_empty_ones_dropped(): void
    {
        $this->assertSame(
            url('/sapi').'?q=limo&sort=price_asc&qurban=1',
            CatalogUrl::species(Species::Cow, 'limo', ['sort' => 'price_asc', 'gender' => '', 'breed' => null, 'qurban' => 1]),
        );
    }
}
