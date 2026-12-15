{{--
    Shared <head> internals. Expects: $seo (array|SeoData|null), $title (string|null), $entry ('app'|'dashboard'), $pwa (bool).
--}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#21462f">
<meta name="format-detection" content="telephone=no">
<meta name="csrf-token" content="{{ csrf_token() }}">
<script>
    try {
        var s = JSON.parse(localStorage.getItem('dj-text-size'));
        if (s === 'small' || s === 'large') document.documentElement.dataset.textSize = s;
    } catch (e) {}
</script>

@if (! empty($seo))
    <x-seo :seo="$seo" />
@else
    <title>{{ filled($title ?? null) ? $title.' - '.($farmName ?? config('app.name')) : ($farmName ?? config('app.name')) }}</title>
@endif
@if (! empty($noindex))
    <meta name="robots" content="noindex, nofollow">
@endif

<link rel="icon" href="/favicon.ico" sizes="32x32">
<link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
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
