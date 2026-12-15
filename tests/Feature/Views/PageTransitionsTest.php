<?php

namespace Tests\Feature\Views;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * Revision 3 · G1: page transitions on the public site and the dashboard.
 * Cross-document View Transitions in CSS, named header/nav groups that stay put,
 * and a lightweight fade fallback for browsers without support.
 */
class PageTransitionsTest extends TestCase
{
    use RefreshDatabase;

    private function css(): string
    {
        return (string) file_get_contents(resource_path('css/app.css'));
    }

    private function renderLayout(string $layout): string
    {
        return Blade::render("@extends('layouts.{$layout}', ['title' => 'Uji'])\n@section('content')<p>Isi</p>@endsection");
    }

    public function test_css_opts_into_cross_document_view_transitions_only_without_reduced_motion(): void
    {
        $css = $this->css();
        $mediaStart = strpos($css, '@media (prefers-reduced-motion: no-preference)');
        $rule = strpos($css, '@view-transition');

        $this->assertNotFalse($rule);
        $this->assertStringContainsString('navigation: auto', $css);
        $this->assertNotFalse($mediaStart);
        $this->assertGreaterThan($mediaStart, $rule, '@view-transition must sit inside the reduced-motion guard.');
    }

    public function test_named_header_and_navigation_groups_do_not_animate(): void
    {
        $css = $this->css();

        foreach (['site-header', 'app-sidebar', 'app-header', 'app-topbar', 'app-tabbar'] as $name) {
            $this->assertStringContainsString("::view-transition-group({$name})", $css, "{$name} must stay put during navigation.");
        }
    }

    public function test_fallback_fades_content_with_opacity_only_and_never_waits_long(): void
    {
        $css = $this->css();

        $this->assertStringContainsString('.vt-fallback [data-page-content]', $css);
        $this->assertStringContainsString('.vt-leaving [data-page-content]', $css);

        $script = (string) file_get_contents(resource_path('js/core/transitions.js'));

        $this->assertMatchesRegularExpression('/LEAVE_DELAY_MS\s*=\s*(\d+)/', $script);
        preg_match('/LEAVE_DELAY_MS\s*=\s*(\d+)/', $script, $matches);
        $this->assertLessThanOrEqual(150, (int) $matches[1], 'The fallback may never delay navigation by more than 150 ms.');

        foreach (['metaKey', 'ctrlKey', 'shiftKey', 'altKey', 'download', 'prefers-reduced-motion', 'pageshow', 'data-no-transition'] as $guard) {
            $this->assertStringContainsString($guard, $script);
        }
    }

    public function test_public_layout_names_the_header_and_marks_the_content(): void
    {
        $html = $this->renderLayout('public');

        $this->assertStringContainsString('[view-transition-name:site-header]', $html);
        $this->assertMatchesRegularExpression('/<main[^>]*data-page-content/', $html);
        $this->assertStringContainsString('vt-fallback', $html, 'The head must flag browsers that need the fallback before first paint.');
    }

    public function test_auth_layout_marks_the_content(): void
    {
        $this->assertMatchesRegularExpression('/<main[^>]*data-page-content/', $this->renderLayout('auth'));
    }

    public function test_dashboard_layout_names_every_persistent_chrome_element_uniquely(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        $html = $this->renderLayout('dashboard');

        foreach (['app-sidebar', 'app-header', 'app-topbar', 'app-tabbar'] as $name) {
            $this->assertSame(1, substr_count($html, "[view-transition-name:{$name}]"), "{$name} must be used exactly once.");
        }

        $this->assertMatchesRegularExpression('/<main[^>]*data-page-content/', $html);
    }
}
