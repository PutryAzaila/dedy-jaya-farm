{{--
    Public site layout.

    Usage:
      @extends('layouts.public', ['page' => 'public/animal', 'seo' => $seo, 'breadcrumbs' => $breadcrumbs])
      @section('content') … @endsection

    Variables (all optional):
      $seo          array|SeoData  → <x-layout.seo> (title/description/canonical/OG/JSON-LD). Without it, $title is used.
      $title        string         plain page title (suffixed with farm name) when no $seo
      $page         string         <body data-page>, loads resources/js/pages/{page}.js
      $breadcrumbs  array          [['label' => .., 'url' => ..], …] shown above content (skip on home)
      $farm         array          settings (farm_name, farm_tagline, whatsapp, address, google_maps_url, instagram_url,
                                   contact_phone, contact_email, opening_hours). Defaults from SettingsService::all()
                                   (if available) then config('farm.settings.*.default').
      $whatsappMessage string      pre-filled text for the floating WhatsApp button
      $hideWhatsappFab bool        hide the floating WhatsApp button (e.g. when the page has its own sticky CTA)
      $hasMobileBottomBar bool     the page has its own fixed bottom bar below lg (lifts the back-to-top button above it)
      $mainClass    string         extra classes for <main>
    Sections: content (required). Stacks: head, scripts, modals.
--}}
@php
    $farm = array_merge(
        collect(config('farm.settings', []))->map(fn ($setting) => $setting['default'] ?? null)->all(),
        (array) rescue(fn () => app(\App\Services\SettingsService::class)->all(), [], false),
        $farm ?? [],
    );
    $farmName = $farm['farm_name'] ?? config('app.name');
    $nav = [
        ['label' => 'Beranda', 'url' => url('/'), 'active' => request()->is('/')],
        ['label' => 'Sapi', 'url' => url('/sapi'), 'active' => request()->is('sapi', 'sapi/*'), 'icon' => 'cow'],
        ['label' => 'Kambing', 'url' => url('/kambing'), 'active' => request()->is('kambing', 'kambing/*'), 'icon' => 'goat'],
        ['label' => 'Terjual', 'url' => url('/terjual'), 'active' => request()->is('terjual'), 'icon' => 'tag'],
        ['label' => 'Kontak', 'url' => url('/kontak'), 'active' => request()->is('kontak'), 'icon' => 'phone'],
    ];
    $entry = 'app';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head', ['entry' => 'app', 'pwa' => false, 'farmName' => $farmName])
</head>
<body x-data data-page="{{ $page ?? '' }}" class="flex min-h-dvh flex-col bg-cream-100">
    <a href="#konten" class="sr-only z-[90] rounded-xl bg-brand-800 px-4 py-3 font-semibold text-white focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Langsung ke isi</a>

    <header x-data="{ menuOpen: false }" class="safe-top sticky top-0 z-40 border-b border-brand-900/8 bg-cream-100 [view-transition-name:site-header]" data-print-hide>
        <div class="container-page flex h-16 items-center justify-between gap-2 sm:gap-3 lg:h-20">
            <x-layout.logo :name="$farmName" href="{{ url('/') }}" />

            <nav aria-label="Menu utama" class="hidden lg:block">
                <ul class="flex items-center gap-1">
                    @foreach ($nav as $item)
                        <li>
                            <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                                class="focus-ring flex min-h-11 items-center rounded-xl px-4 font-semibold text-ink-muted transition hover:bg-brand-50 hover:text-brand-900 aria-[current=page]:bg-brand-800 aria-[current=page]:text-white">
                                {{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="flex shrink-0 items-center gap-1 min-[360px]:gap-2">
                @unless ($hideWhatsappFab ?? false)
                    <x-ui.whatsapp-button :number="$farm['whatsapp'] ?? null" label="WhatsApp" size="sm" class="hidden sm:inline-flex" :message="'Halo '.$farmName.', saya ingin bertanya tentang ternak.'" />
                @endunless
                <button type="button" class="focus-ring tap grid place-items-center rounded-xl text-brand-800 hover:bg-brand-50 lg:hidden"
                    @click="menuOpen = true" aria-controls="menu-seluler" :aria-expanded="menuOpen.toString()">
                    <x-ui.icon name="menu" class="size-7" /><span class="sr-only">Buka menu</span>
                </button>
            </div>
        </div>

        {{-- Mobile slide-over --}}
        <template x-teleport="body">
            <div x-show="menuOpen" x-cloak class="fixed inset-0 z-[60] lg:hidden" role="dialog" aria-modal="true" aria-label="Menu" id="menu-seluler">
                <div x-show="menuOpen" x-transition.opacity class="absolute inset-0 bg-brand-950/60" @click="menuOpen = false"></div>
                <div x-show="menuOpen" x-trap.noscroll.inert="menuOpen" @keydown.escape.prevent.stop="menuOpen = false"
                    x-transition:enter="transition ease-out duration-300 motion-reduce:transition-none" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
                    x-transition:leave="transition ease-in duration-200 motion-reduce:transition-none" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
                    class="absolute inset-y-0 right-0 flex w-[min(22rem,88vw)] flex-col gap-6 overflow-y-auto bg-cream-50 px-5 safe-pt-5 safe-pb-5 shadow-sheet">
                    <div class="flex items-center justify-between">
                        <x-layout.logo :name="$farmName" />
                        <button type="button" class="tap grid place-items-center rounded-xl hover:bg-cream-200" @click="menuOpen = false">
                            <x-ui.icon name="x" class="size-7" /><span class="sr-only">Tutup menu</span>
                        </button>
                    </div>
                    <nav aria-label="Menu utama">
                        <ul class="flex flex-col gap-1.5">
                            @foreach ($nav as $item)
                                <li>
                                    <a href="{{ $item['url'] }}" @click="menuOpen = false" @if ($item['active']) aria-current="page" @endif
                                        class="focus-ring flex min-h-14 items-center gap-3 rounded-2xl px-4 text-lg font-semibold text-brand-900 hover:bg-brand-50 aria-[current=page]:bg-brand-800 aria-[current=page]:text-white">
                                        <x-ui.icon :name="$item['icon'] ?? 'home'" class="size-6" />{{ $item['label'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                    <x-ui.whatsapp-button :number="$farm['whatsapp'] ?? null" block size="lg" :message="'Halo '.$farmName.', saya ingin bertanya tentang ternak.'" />
                </div>
            </div>
        </template>
    </header>

    <main id="konten" tabindex="-1" data-page-content class="flex-1 focus:outline-none {{ $mainClass ?? '' }}">
        @if (! empty($breadcrumbs))
            <div class="container-page pt-4 sm:pt-6"><x-layout.breadcrumbs :items="$breadcrumbs" /></div>
        @endif
        @yield('content')
    </main>

    <footer id="kontak" class="mt-16 bg-brand-900 text-white/85" data-print-hide>
        <div class="container-page grid grid-cols-1 gap-10 py-12 sm:grid-cols-2 lg:grid-cols-4">
            <div class="flex flex-col gap-3">
                <x-layout.logo :name="$farmName" light />
                @if ($farm['farm_tagline'] ?? null)
                    <p class="text-white/75">{{ $farm['farm_tagline'] }}</p>
                @endif
                <x-ui.whatsapp-button :number="$farm['whatsapp'] ?? null" class="mt-2 w-fit" :message="'Halo '.$farmName.', saya ingin bertanya tentang ternak.'" />
            </div>
            <div class="flex flex-col gap-3">
                <h2 class="text-base font-bold text-white">Alamat</h2>
                @if ($farm['address'] ?? null)
                    <p class="flex gap-2"><x-ui.icon name="map-pin" class="mt-1 size-5 text-accent-300" /><span>{{ $farm['address'] }}</span></p>
                @endif
                @if ($farm['google_maps_url'] ?? null)
                    <a href="{{ $farm['google_maps_url'] }}" target="_blank" rel="noopener" class="focus-ring inline-flex w-fit items-center gap-1.5 rounded font-semibold text-accent-300 underline-offset-4 hover:underline">
                        Buka di Google Maps <x-ui.icon name="external" class="size-4" />
                    </a>
                @endif
                @if ($farm['opening_hours'] ?? null)
                    <p class="flex gap-2"><x-ui.icon name="clock" class="mt-1 size-5 text-accent-300" /><span>{{ $farm['opening_hours'] }}</span></p>
                @endif
            </div>
            <div class="flex flex-col gap-3">
                <h2 class="text-base font-bold text-white"><a href="{{ url('/kontak') }}" class="focus-ring rounded hover:underline">Hubungi kami</a></h2>
                <ul class="flex flex-col gap-2">
                    @if ($farm['whatsapp'] ?? null)
                        <li class="flex items-center gap-2"><x-ui.icon name="whatsapp" class="size-5 text-accent-300" />{{ $farm['whatsapp'] }}</li>
                    @endif
                    @if ($farm['contact_phone'] ?? null)
                        <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $farm['contact_phone']) }}" class="focus-ring flex items-center gap-2 rounded hover:text-white"><x-ui.icon name="phone" class="size-5 text-accent-300" />{{ $farm['contact_phone'] }}</a></li>
                    @endif
                    @if ($farm['contact_email'] ?? null)
                        <li><a href="mailto:{{ $farm['contact_email'] }}" class="focus-ring flex items-center gap-2 rounded hover:text-white"><x-ui.icon name="mail" class="size-5 text-accent-300" />{{ $farm['contact_email'] }}</a></li>
                    @endif
                    @if ($farm['instagram_url'] ?? null)
                        <li><a href="{{ $farm['instagram_url'] }}" target="_blank" rel="noopener" class="focus-ring flex items-center gap-2 rounded hover:text-white"><x-ui.icon name="instagram" class="size-5 text-accent-300" />Instagram</a></li>
                    @endif
                </ul>
            </div>
            <div class="flex flex-col gap-3">
                <h2 class="text-base font-bold text-white">Jelajahi</h2>
                <ul class="flex flex-col gap-2">
                    <li><a href="{{ url('/sapi') }}" class="focus-ring rounded hover:text-white">Sapi tersedia</a></li>
                    <li><a href="{{ url('/kambing') }}" class="focus-ring rounded hover:text-white">Kambing tersedia</a></li>
                    <li><a href="{{ url('/terjual') }}" class="focus-ring rounded hover:text-white">Sudah terjual</a></li>
                    <li><a href="{{ url('/kontak') }}" class="focus-ring rounded hover:text-white">Kontak &amp; lokasi</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10">
            <div class="container-page flex flex-col gap-3 py-5 text-sm text-white/80 sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ now()->year }} {{ $farmName }}. Semua hak dilindungi.</p>
                <a href="{{ url('/dashboard/masuk') }}" rel="nofollow" class="focus-ring inline-flex min-h-11 w-fit items-center gap-1.5 rounded font-medium hover:text-white">
                    <x-ui.icon name="lock" class="size-4" /> Masuk Pengelola
                </a>
            </div>
        </div>
    </footer>

    @unless ($hideWhatsappFab ?? false)
        <x-ui.whatsapp-button floating :number="$farm['whatsapp'] ?? null" label="Tanya" class="sm:hidden"
            :message="$whatsappMessage ?? 'Halo '.$farmName.', saya ingin bertanya tentang ternak.'" />
    @endunless

    {{-- Back to top (lib/back-to-top.js): appears after ~1.5 screens; sits above the WhatsApp button / sticky bar on phones. --}}
    <button type="button" data-back-to-top data-visible="false" inert aria-hidden="true" data-print-hide
        @class([
            'focus-ring fixed right-4 z-40 grid size-12 place-items-center rounded-full bg-brand-800 text-white shadow-lift transition duration-300 ease-out hover:bg-brand-700 sm:right-6 sm:size-14',
            'pointer-events-none translate-y-3 opacity-0 data-[visible=true]:pointer-events-auto data-[visible=true]:translate-y-0 data-[visible=true]:opacity-100 motion-reduce:transition-none',
            'bottom-[calc(6.5rem+env(safe-area-inset-bottom))] lg:bottom-6' => $hasMobileBottomBar ?? false,
            'bottom-[calc(5.5rem+env(safe-area-inset-bottom))] sm:bottom-6' => ! ($hasMobileBottomBar ?? false) && ! ($hideWhatsappFab ?? false),
            'bottom-[calc(1rem+env(safe-area-inset-bottom))] sm:bottom-6' => ! ($hasMobileBottomBar ?? false) && ($hideWhatsappFab ?? false),
        ])>
        <x-ui.icon name="chevron-up" class="size-7" />
        <span class="sr-only">Kembali ke atas</span>
    </button>

    <x-layout.toast-container :flash="session('status') ? ['message' => session('status'), 'tone' => 'success'] : null" />
    <x-ui.confirm-dialog />
    @stack('modals')
    @stack('scripts')
</body>
</html>
