{{--
    Centered friendly card layout for login, setup wizard, password reset. Always noindex.

    Usage:
      @extends('layouts.auth', ['title' => 'Masuk', 'page' => 'auth/login', 'illustration' => 'barn', 'wide' => false])
      @section('content') …form… @endsection
      @section('below') …links under the card… @endsection   (optional)

    Variables: $title, $page, $heading (big card title; default $title), $subtitle, $illustration (cow|goat|barn|null),
               $wide (bool, wider card for the setup wizard), $farm (see layouts.public)
    Sections: content, below. Stacks: head, scripts.
--}}
@php
    $farm = array_merge(
        collect(config('farm.settings', []))->map(fn ($setting) => $setting['default'] ?? null)->all(),
        (array) rescue(fn () => app(\App\Services\SettingsService::class)->all(), [], false),
        $farm ?? [],
    );
    $farmName = $farm['farm_name'] ?? config('app.name');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head', ['entry' => 'app', 'pwa' => false, 'noindex' => true, 'seo' => null, 'farmName' => $farmName])
</head>
<body x-data data-page="{{ $page ?? '' }}" class="min-h-dvh bg-cream-100">
    <div class="pointer-events-none fixed inset-x-0 top-0 -z-10 h-72 bg-gradient-to-b from-brand-100/70 to-transparent" aria-hidden="true"></div>
    <main id="konten" class="safe-top safe-bottom flex min-h-dvh flex-col items-center justify-center gap-6 px-4 py-10">
        <x-logo :name="$farmName" href="{{ url('/') }}" />
        <div @class(['w-full rounded-sheet bg-white p-6 shadow-lift ring-1 ring-brand-900/5 sm:p-8 motion-safe:animate-pop', 'max-w-2xl' => $wide ?? false, 'max-w-md' => ! ($wide ?? false)])>
            @if (! empty($illustration))
                <x-illustration :name="$illustration" class="mx-auto -mt-2 mb-3 w-32" />
            @endif
            @if (! empty($heading ?? $title ?? null))
                <h1 class="text-center text-2xl">{{ $heading ?? $title }}</h1>
            @endif
            @if (! empty($subtitle))
                <p class="mt-2 text-center text-ink-muted">{{ $subtitle }}</p>
            @endif
            <div class="mt-6">
                @yield('content')
            </div>
        </div>
        @hasSection('below')
            <div class="text-center text-ink-muted">@yield('below')</div>
        @endif
        <div class="flex flex-col items-center gap-3">
            <x-text-size-toggle />
            <a href="{{ url('/') }}" class="focus-ring inline-flex min-h-11 items-center gap-1.5 rounded font-semibold text-brand-700 hover:text-brand-900">
                <x-icon name="arrow-left" class="size-5" /> Kembali ke website
            </a>
        </div>
    </main>
    <x-toast-container :flash="session('status') ? ['message' => session('status'), 'tone' => session('status_tone', 'success')] : null" />
    @stack('scripts')
</body>
</html>
