{{--
    Shared <head> internals. Expects: $seo (array|SeoData|null), $title (string|null), $entry ('app'|'dashboard'), $pwa (bool).
--}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#21462f">
<meta name="format-detection" content="telephone=no">
<meta name="csrf-token" content="{{ csrf_token() }}">
{{-- Page transitions: flag browsers without cross-document View Transitions before first paint (fallback fade, see core/transitions.js). --}}
<script>(function(d,w){try{if(!('PageRevealEvent' in w)&&!w.matchMedia('(prefers-reduced-motion: reduce)').matches){d.documentElement.classList.add('vt-fallback')}}catch(e){}})(document,window);</script>

@if (! empty($seo))
    <x-layout.seo :seo="$seo" />
@else
    <title>{{ filled($title ?? null) ? $title.' - '.($farmName ?? config('app.name')) : ($farmName ?? config('app.name')) }}</title>
@endif
@if (! empty($noindex))
    <meta name="robots" content="noindex, nofollow">
@endif

@php($logoUrl = rescue(fn () => app(\App\Services\SettingsService::class)->logoUrl(), null, false))
@if ($logoUrl)
    <link rel="icon" href="{{ $logoUrl }}">
    <link rel="apple-touch-icon" href="{{ $logoUrl }}">
@else
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
@endif
@if (! empty($pwa))
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ $farmName ?? config('app.name') }}">
@endif

@fonts
@vite(['resources/css/app.css', ($entry ?? 'app') === 'dashboard' ? 'resources/js/dashboard.js' : 'resources/js/app.js'])
@stack('head')
