<?php

namespace Tests\Unit\Support;

use App\Support\FormControlAttributes;
use Illuminate\View\ComponentAttributeBag;
use PHPUnit\Framework\TestCase;

class FormControlAttributesTest extends TestCase
{
    public function test_listeners_and_layout_attributes_go_to_the_outer_wrapper(): void
    {
        [$outer, $inner] = FormControlAttributes::split(new ComponentAttributeBag([
            '@change' => 'pickBuyer($event.detail.option)',
            'x-on:create' => 'form.name = $event.detail.query',
            '@search.debounce' => 'load()',
            'class' => 'flex-1',
            'style' => 'order: 2',
            'x-model' => 'form.breed_id',
            'id' => 'ras',
            'data-test' => 'combobox',
        ]));

        $this->assertSame([
            '@change' => 'pickBuyer($event.detail.option)',
            'x-on:create' => 'form.name = $event.detail.query',
            '@search.debounce' => 'load()',
            'class' => 'flex-1',
            'style' => 'order: 2',
        ], $outer->getAttributes());

        $this->assertSame([
            'x-model' => 'form.breed_id',
            'id' => 'ras',
            'data-test' => 'combobox',
        ], $inner->getAttributes());
    }

    public function test_empty_bag_splits_into_two_empty_bags(): void
    {
        [$outer, $inner] = FormControlAttributes::split(new ComponentAttributeBag);

        $this->assertSame([], $outer->getAttributes());
        $this->assertSame([], $inner->getAttributes());
    }
}
