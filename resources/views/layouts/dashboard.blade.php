{{--
    Dashboard (admin) layout — desktop sidebar + top bar; mobile app bar + bottom tab bar + action sheets.
    Always noindex. Loads resources/js/dashboard.js (PWA/SW + dashboard components).

    Usage:
      @extends('layouts.dashboard', ['title' => 'Ternak', 'page' => 'dashboard/animals/index', 'breadcrumbs' => [...], 'back' => url('/dashboard')])
      @section('content') … @endsection

    Variables (all optional):
      $title        string  page title (app bar + <title>)
      $page         string  <body data-page> → resources/js/pages/{page}.js
      $breadcrumbs  array   [['label' => .., 'url' => ..], …] (desktop top bar)
      $back         string  URL for the mobile app-bar back button (hidden when null)
      $farm         array   settings (see layouts.public)
      $appUser      array   ['id','name','email','is_owner','permissions'=>[]] → <script id="app-user"> for $store.auth.
                            Default: built from auth()->user() + Gate checks of App\Enums\PermissionKey.
      $quickActions array   override the "+ Catat" sheet items: [['label','description','icon','url','permission'], …]
      $logoutUrl    string  POST target for logout (default route('logout') if defined, else /dashboard/keluar)
      $hideTabBar   bool    hide the mobile bottom tab bar (e.g. full-screen stepper with its own sticky action)
    Sections: content. Stacks: head, scripts, modals, appbar-actions (mobile right-side buttons).
--}}
@php
    $farm = array_merge(
        collect(config('farm.settings', []))->map(fn ($setting) => $setting['default'] ?? null)->all(),
        (array) rescue(fn () => app(\App\Services\SettingsService::class)->all(), [], false),
        $farm ?? [],
    );
    $farmName = $farm['farm_name'] ?? config('app.name');
    $user = rescue(fn () => auth()->user(), null, false);
    $can = fn (?string $permission): bool => $permission === null || (bool) rescue(fn () => $user?->can($permission), false, false);
    $canAny = fn (array $permissions): bool => collect($permissions)->contains(fn ($permission) => $can($permission));

    $appUser ??= $user ? [
        'id' => $user->getKey(),
        'name' => $user->name,
        'email' => $user->email ?? null,
        'is_owner' => (bool) rescue(fn () => $user->isOwner(), false, false),
        'permissions' => class_exists(\App\Enums\PermissionKey::class)
            ? collect(\App\Enums\PermissionKey::values())->filter(fn ($permission) => $can($permission))->values()->all()
            : [],
    ] : null;

    $menu = [
        ['group' => null, 'items' => [
            ['label' => 'Beranda', 'icon' => 'home', 'url' => url('/dashboard'), 'active' => request()->is('dashboard'), 'permission' => 'dashboard:home:view'],
        ]],
        ['group' => 'Peternakan', 'items' => [
            ['label' => 'Ternak', 'icon' => 'cow', 'url' => url('/dashboard/ternak'), 'active' => request()->is('dashboard/ternak*'), 'permission' => 'dashboard:animals:view'],
            ['label' => 'Ras Ternak', 'icon' => 'tag', 'url' => url('/dashboard/ras'), 'active' => request()->is('dashboard/ras*'), 'permission' => 'dashboard:breeds:view'],
            ['label' => 'Kesehatan & Jadwal', 'icon' => 'syringe', 'url' => url('/dashboard/kesehatan'), 'active' => request()->is('dashboard/kesehatan*'), 'permission' => 'dashboard:health:view'],
            ['label' => 'Booking & Penjualan', 'icon' => 'cash', 'url' => url('/dashboard/penjualan'), 'active' => request()->is('dashboard/penjualan*', 'dashboard/booking*'), 'permission' => 'view-sales-area'],
            ['label' => 'QR Code', 'icon' => 'qr', 'url' => url('/dashboard/qr'), 'active' => request()->is('dashboard/qr*'), 'permission' => 'dashboard:qr:view'],
            ['label' => 'Laporan', 'icon' => 'chart', 'url' => url('/dashboard/laporan'), 'active' => request()->is('dashboard/laporan*'), 'permission' => 'dashboard:reports:view'],
        ]],
        ['group' => 'Pengaturan', 'items' => [
            ['label' => 'Pengaturan', 'icon' => 'settings', 'url' => url('/dashboard/pengaturan'), 'active' => request()->is('dashboard/pengaturan*'), 'permission' => 'dashboard:settings:view'],
            ['label' => 'Pengguna', 'icon' => 'users', 'url' => url('/dashboard/pengguna'), 'active' => request()->is('dashboard/pengguna*'), 'permission' => 'dashboard:users:view'],
            ['label' => 'Peran & Akses', 'icon' => 'shield', 'url' => url('/dashboard/peran'), 'active' => request()->is('dashboard/peran*'), 'permission' => 'dashboard:roles:view'],
        ]],
    ];
    $menu = collect($menu)
        ->map(function ($group) use ($can, $canAny) {
            $group['items'] = array_values(array_filter($group['items'], fn ($item) => isset($item['permissions']) ? $canAny($item['permissions']) : $can($item['permission'] ?? null)));

            return $group;
        })
        ->filter(fn ($group) => count($group['items']) > 0)
        ->values()
        ->all();

    $quickActions = collect($quickActions ?? [
        ['label' => 'Catat timbang', 'description' => 'Catat bobot ternak hari ini', 'icon' => 'scale', 'url' => url('/dashboard/catat/timbang'), 'permission' => 'dashboard:weights:create'],
        ['label' => 'Catat vaksin / perawatan', 'description' => 'Vaksin, obat cacing, vitamin, pemeriksaan', 'icon' => 'syringe', 'url' => url('/dashboard/catat/kesehatan'), 'permission' => 'dashboard:health:create'],
        ['label' => 'Tambah ternak', 'description' => 'Daftarkan sapi atau kambing baru', 'icon' => 'plus', 'url' => url('/dashboard/ternak/baru'), 'permission' => 'dashboard:animals:create'],
        ['label' => 'Buat QR', 'description' => 'Buat & pasang QR untuk ternak', 'icon' => 'qr', 'url' => url('/dashboard/qr?aksi=buat'), 'permission' => 'dashboard:qr:create'],
    ])->filter(fn ($action) => $can($action['permission'] ?? null))->values()->all();

    $tabItems = collect([
        ['label' => 'Beranda', 'icon' => 'home', 'url' => url('/dashboard'), 'active' => request()->is('dashboard'), 'permission' => 'dashboard:home:view'],
        ['label' => 'Ternak', 'icon' => 'cow', 'url' => url('/dashboard/ternak'), 'active' => request()->is('dashboard/ternak*'), 'permission' => 'dashboard:animals:view'],
    ])->filter(fn ($item) => $can($item['permission']))->values()->all();
    // 4th tab follows permissions: QR for owners, health schedule for workers without QR access (never a 403 link).
    $tabItemsRight = collect([
        ['label' => 'QR', 'icon' => 'qr', 'url' => url('/dashboard/qr'), 'active' => request()->is('dashboard/qr*'), 'menuLabel' => 'QR Code', 'permission' => 'dashboard:qr:view'],
        ['label' => 'Jadwal', 'icon' => 'syringe', 'url' => url('/dashboard/kesehatan'), 'active' => request()->is('dashboard/kesehatan*'), 'menuLabel' => 'Kesehatan & Jadwal', 'permission' => 'dashboard:health:view'],
    ])->filter(fn ($item) => $can($item['permission']))->take(1)->values()->all();
    $tabColumns = [2 => 'grid-cols-2', 3 => 'grid-cols-3', 4 => 'grid-cols-4', 5 => 'grid-cols-5'][count($tabItems) + count($tabItemsRight) + 2];
    $canViewProfile = $can('dashboard:profile:view');
    $canSearchAnimals = (bool) $user?->can('viewAny', \App\Models\Animal::class);
    $tabBarLabels = [...array_column($tabItems, 'label'), ...array_column($tabItemsRight, 'menuLabel')];
    $moreActive = collect($menu)->pluck('items')->flatten(1)->contains(fn ($item) => $item['active'] && ! in_array($item['label'], $tabBarLabels));
    $logoutUrl ??= \Illuminate\Support\Facades\Route::has('logout') ? route('logout') : url('/dashboard/keluar');
    $logoutConfirm = [
        'title' => 'Keluar dari dasbor?',
        'message' => 'Untuk membuka dasbor lagi, Anda perlu masuk dengan email dan kata sandi.',
        'confirmText' => 'Ya, keluar',
        'cancelText' => 'Tetap di sini',
    ];
    $initials = $user ? collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->join('') : '?';
    $hideTabBar ??= false;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head', ['entry' => 'dashboard', 'pwa' => true, 'noindex' => true, 'seo' => null, 'farmName' => $farmName])
</head>
<body x-data data-page="{{ $page ?? '' }}" @class([
    'min-h-dvh bg-cream-100 [--app-bar-height:3.75rem] lg:[--app-bar-height:4.5rem]',
    '[--tabbar-h:calc(4.5rem+env(safe-area-inset-bottom))] lg:[--tabbar-h:0px]' => ! $hideTabBar,
])>
    @if ($appUser)
        <script type="application/json" id="app-user">@json($appUser)</script>
    @endif
    <a href="#konten" class="sr-only z-[90] rounded-xl bg-brand-800 px-4 py-3 font-semibold text-white focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Langsung ke isi</a>

    {{-- Desktop sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-72 flex-col border-r border-brand-900/8 bg-white lg:flex [view-transition-name:app-sidebar]" data-print-hide>
        <div class="flex h-[4.5rem] items-center border-b border-line px-5">
            <x-layout.logo :name="$farmName" href="{{ url('/dashboard') }}" />
        </div>
        <nav aria-label="Menu pengelola" class="flex-1 overflow-y-auto px-3 py-4">
            @foreach ($menu as $group)
                <div class="mb-4">
                    @if ($group['group'])
                        <p class="px-3 pb-1.5 text-xs font-bold tracking-wider text-ink-soft uppercase">{{ $group['group'] }}</p>
                    @endif
                    <ul class="flex flex-col gap-0.5">
                        @foreach ($group['items'] as $item)
                            <li>
                                <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                                    class="focus-ring flex min-h-12 items-center gap-3 rounded-xl px-3 font-semibold text-ink-muted transition hover:bg-brand-50 hover:text-brand-900 aria-[current=page]:bg-brand-800 aria-[current=page]:text-white">
                                    <x-ui.icon :name="$item['icon']" class="size-6" />{{ $item['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>
        <div class="border-t border-line p-4">
            <a href="{{ url('/') }}" target="_blank" class="focus-ring flex min-h-11 items-center gap-2 rounded-xl px-3 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                <x-ui.icon name="external" class="size-5" /> Lihat website
            </a>
        </div>
    </aside>

    <div class="lg:pl-72">
        {{-- Mobile app bar --}}
        <header class="safe-top sticky top-0 z-30 border-b border-brand-900/8 bg-cream-100 lg:hidden [view-transition-name:app-header]" data-print-hide>
            <div class="flex h-[3.75rem] items-center gap-1 px-2">
                @if (! empty($back))
                    <a href="{{ $back }}" class="focus-ring tap grid place-items-center rounded-xl text-brand-800 hover:bg-brand-50">
                        <x-ui.icon name="arrow-left" class="size-6" /><span class="sr-only">Kembali</span>
                    </a>
                @else
                    <x-layout.logo :name="$farmName" mark-only href="{{ url('/dashboard') }}" class="ml-1.5 mr-1" />
                @endif
                <p class="min-w-0 flex-1 truncate px-1 text-lg font-bold text-brand-900">{{ $title ?? 'Beranda' }}</p>
                @stack('appbar-actions')
                <a href="{{ url('/dashboard/ternak') }}?cari=1" class="focus-ring tap grid place-items-center rounded-xl text-brand-800 hover:bg-brand-50">
                    <x-ui.icon name="search" class="size-6" /><span class="sr-only">Cari ternak</span>
                </a>
            </div>
        </header>

        {{-- Desktop top bar --}}
        <header class="sticky top-0 z-30 hidden h-[4.5rem] items-center gap-6 border-b border-brand-900/8 bg-cream-100 px-8 lg:flex [view-transition-name:app-topbar]" data-print-hide>
            <div class="min-w-0 flex-1">
                @if (! empty($breadcrumbs))
                    <x-layout.breadcrumbs :items="$breadcrumbs" />
                @else
                    <p class="truncate text-lg font-bold text-brand-900">{{ $title ?? 'Beranda' }}</p>
                @endif
            </div>
            @if ($canSearchAnimals)
                {{-- Global search: live preview of matching animals (components/dashboard-search.js); plain GET without JS. --}}
                <form action="{{ url('/dashboard/ternak') }}" method="get" role="search" class="relative w-72 xl:w-80 2xl:w-96"
                    x-data="dashboardSearch({ q: @js((string) request('q', '')), listUrl: @js(url('/dashboard/ternak')) })"
                    @submit="submit($event)" @click.outside="close()" @keydown.escape.prevent="onEscape()">
                    <label for="cari-dashboard" class="sr-only">Cari ternak</label>
                    <x-ui.icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-ink-soft" />
                    <input id="cari-dashboard" x-ref="input" type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama / nomor ternak…" autocomplete="off" maxlength="100"
                        x-model="query" @input="onInput()" @focus="if (trimmed) { show(); if (!searched) onInput(); }"
                        @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)"
                        role="combobox" aria-autocomplete="list" aria-controls="cari-dashboard-hasil" :aria-expanded="open.toString()"
                        :aria-activedescendant="active >= 0 ? `cari-dashboard-opsi-${active}` : null"
                        class="min-h-11 w-full rounded-xl border-0 bg-white pr-10 pl-11 text-base shadow-sm ring-1 ring-cream-300 placeholder:text-ink-soft focus:ring-2 focus:ring-brand-600 focus:outline-none">
                    <span x-show="loading" x-cloak class="absolute top-1/2 right-3.5 size-4 -translate-y-1/2 animate-spin rounded-full border-2 border-brand-200 border-t-brand-700" aria-hidden="true"></span>

                    <div x-show="open && trimmed" x-cloak x-ref="panel" id="cari-dashboard-hasil" role="listbox" aria-label="Hasil pencarian ternak"
                        x-transition:enter="transition ease-out duration-150 motion-reduce:transition-none" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-100 motion-reduce:transition-none" x-transition:leave-end="opacity-0"
                        class="scroll-area absolute top-full right-0 z-50 mt-2 max-h-[min(70vh,30rem)] w-[min(28rem,calc(100vw-2rem))] overflow-y-auto overscroll-contain rounded-2xl bg-white p-2 text-left shadow-lift ring-1 ring-brand-900/10">
                        <p x-show="tooShort" class="px-3 py-3 text-ink-muted">Ketik minimal 2 huruf untuk mencari.</p>

                        <template x-if="!tooShort && loading && !results.length">
                            <div class="flex flex-col gap-1" aria-hidden="true">
                                <template x-for="i in 3" :key="i">
                                    <div class="flex items-center gap-3 rounded-xl px-3 py-2">
                                        <span class="skeleton size-11 shrink-0 rounded-lg"></span>
                                        <span class="flex flex-1 flex-col gap-1.5"><span class="skeleton h-4 w-1/3 rounded"></span><span class="skeleton h-3 w-2/3 rounded"></span></span>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <p x-show="failed" class="px-3 py-3 font-semibold text-danger-700" role="alert">Pencarian gagal. Periksa sinyal lalu coba lagi.</p>

                        <template x-if="!tooShort && !loading && !failed && searched && !results.length">
                            <div class="flex flex-col items-start gap-1 px-3 py-3">
                                <p class="font-semibold text-brand-900">Tidak ada ternak “<span x-text="searched"></span>”</p>
                                <p class="text-sm text-ink-muted">Coba nomor tag (mis. S-012), nama, atau ras.</p>
                            </div>
                        </template>

                        <template x-for="(animal, index) in results" :key="animal.id">
                            <a :href="animal.admin_url" :id="`cari-dashboard-opsi-${index}`" :data-index="index" role="option" :aria-selected="(active === index).toString()"
                                @mouseenter="active = index"
                                class="flex items-center gap-3 rounded-xl px-3 py-2 transition-colors" :class="active === index ? 'bg-brand-50' : 'hover:bg-cream-100'">
                                <span class="relative grid size-11 shrink-0 place-items-center overflow-hidden rounded-lg bg-cream-200 text-brand-700/60">
                                    <template x-if="animal.cover_photo?.thumb_url">
                                        <img :src="animal.cover_photo.thumb_url" alt="" class="size-full object-cover" loading="lazy" width="44" height="44">
                                    </template>
                                    <template x-if="!animal.cover_photo?.thumb_url">
                                        <span>
                                            <x-ui.icon name="cow" class="size-6" x-show="animal.species.value === 'cow'" />
                                            <x-ui.icon name="goat" class="size-6" x-show="animal.species.value !== 'cow'" />
                                        </span>
                                    </template>
                                </span>
                                <span class="flex min-w-0 flex-1 flex-col">
                                    <span class="nums truncate font-bold text-brand-900" x-text="animal.tag_number"></span>
                                    <span class="truncate text-sm text-ink-muted" x-text="subtitle(animal)"></span>
                                </span>
                                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset" :class="toneClass(animal.status.tone)" x-text="animal.status.label"></span>
                            </a>
                        </template>

                        <template x-if="!tooShort && (results.length || (searched && !loading))">
                            <a :href="listHref" :id="`cari-dashboard-opsi-${results.length}`" :data-index="results.length" role="option" :aria-selected="(active === results.length).toString()"
                                @mouseenter="active = results.length"
                                class="mt-1 flex min-h-11 items-center justify-between gap-2 rounded-xl border-t border-line px-3 font-semibold text-brand-800" :class="active === results.length ? 'bg-brand-50' : 'hover:bg-cream-100'">
                                <span x-text="results.length ? moreLabel : 'Cari di daftar ternak'"></span>
                                <x-ui.icon name="arrow-right" class="size-5" />
                            </a>
                        </template>
                    </div>
                </form>
            @endif
            @if ($user)
                <div x-data="{ open: false }" class="relative" @keydown.escape="open = false" @click.outside="open = false">
                    <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="menu"
                        class="focus-ring flex min-h-11 items-center gap-2 rounded-xl py-1 pr-2 pl-1 hover:bg-brand-50">
                        <span class="grid size-10 place-items-center rounded-full bg-accent-300 font-bold text-brand-950">{{ $initials }}</span>
                        <span class="max-w-32 truncate font-semibold text-brand-900">{{ $user->name }}</span>
                        <x-ui.icon name="chevron-down" class="size-4 text-ink-soft" />
                    </button>
                    <div x-show="open" x-cloak x-transition.origin.top.right role="menu"
                        class="absolute right-0 mt-2 w-60 rounded-2xl bg-white p-2 shadow-lift ring-1 ring-line">
                        @if ($canViewProfile)
                            <a role="menuitem" href="{{ url('/dashboard/profil') }}" class="flex min-h-11 items-center gap-2 rounded-xl px-3 font-medium hover:bg-brand-50"><x-ui.icon name="user" /> Profil & kata sandi</a>
                        @endif
                        <form method="post" action="{{ $logoutUrl }}" x-confirm="{{ \Illuminate\Support\Js::from($logoutConfirm) }}">
                            @csrf
                            <button role="menuitem" type="submit" class="flex min-h-11 w-full items-center gap-2 rounded-xl px-3 font-medium text-danger-700 hover:bg-danger-50"><x-ui.icon name="logout" /> Keluar</button>
                        </form>
                    </div>
                </div>
            @endif
        </header>

        <main id="konten" tabindex="-1" data-page-content class="mx-auto w-full max-w-6xl px-4 pt-4 focus:outline-none sm:px-6 lg:px-8 lg:pt-8 lg:pb-12 {{ $hideTabBar ? 'pb-10' : 'pb-safe-nav' }}">
            @yield('content')
        </main>
    </div>

    {{-- Mobile bottom tab bar --}}
    @unless ($hideTabBar)
        <nav data-bottom-bar aria-label="Menu bawah" class="safe-bottom fixed inset-x-0 bottom-0 z-40 border-t border-brand-900/10 bg-white lg:hidden [view-transition-name:app-tabbar]" data-print-hide>
            <ul @class(['mx-auto grid h-[4.5rem] max-w-lg items-stretch', $tabColumns])>
                @foreach ($tabItems as $item)
                    <li>
                        <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                            class="group flex h-full flex-col items-center justify-center gap-0.5 text-xs font-semibold text-ink-muted aria-[current=page]:text-brand-800">
                            <span class="grid h-8 w-14 place-items-center rounded-full transition group-aria-[current=page]:bg-brand-100"><x-ui.icon :name="$item['icon']" class="size-6" /></span>
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
                <li class="flex items-start justify-center">
                    <button type="button" @click="$dispatch('open-modal', 'aksi-catat')"
                        class="focus-ring group -mt-5 flex flex-col items-center gap-1 rounded-2xl text-xs font-bold text-brand-900">
                        <span class="grid size-14 place-items-center rounded-full bg-accent-400 text-brand-950 shadow-lift ring-4 ring-cream-100 transition motion-safe:group-active:scale-95">
                            <x-ui.icon name="plus" class="size-7" stroke-width="2.6" />
                        </span>
                        Catat
                    </button>
                </li>
                @foreach ($tabItemsRight as $item)
                    <li>
                        <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                            class="group flex h-full flex-col items-center justify-center gap-0.5 text-xs font-semibold text-ink-muted aria-[current=page]:text-brand-800">
                            <span class="grid h-8 w-14 place-items-center rounded-full transition group-aria-[current=page]:bg-brand-100"><x-ui.icon :name="$item['icon']" class="size-6" /></span>
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
                <li>
                    <button type="button" @click="$dispatch('open-modal', 'menu-lainnya')" @if ($moreActive) aria-current="page" @endif
                        class="group flex h-full w-full flex-col items-center justify-center gap-0.5 text-xs font-semibold text-ink-muted aria-[current=page]:text-brand-800">
                        <span class="grid h-8 w-14 place-items-center rounded-full transition group-aria-[current=page]:bg-brand-100"><x-ui.icon name="menu" class="size-6" /></span>
                        Lainnya
                    </button>
                </li>
            </ul>
        </nav>
    @endunless

    {{-- "+ Catat" action sheet --}}
    <x-ui.bottom-sheet name="aksi-catat" title="Mau mencatat apa?">
        <ul class="flex flex-col gap-2 pb-2">
            @forelse ($quickActions as $action)
                <li>
                    <a href="{{ $action['url'] }}" class="focus-ring flex min-h-16 items-center gap-4 rounded-2xl bg-white p-3 shadow-sm ring-1 ring-line hover:ring-brand-300">
                        <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-brand-100 text-brand-800"><x-ui.icon :name="$action['icon']" class="size-6" /></span>
                        <span class="flex flex-1 flex-col">
                            <span class="font-bold text-brand-900">{{ $action['label'] }}</span>
                            @isset($action['description'])<span class="text-sm text-ink-muted">{{ $action['description'] }}</span>@endisset
                        </span>
                        <x-ui.icon name="chevron-right" class="size-5 text-ink-soft" />
                    </a>
                </li>
            @empty
                <li class="text-ink-muted">Belum ada tindakan yang bisa Anda lakukan.</li>
            @endforelse
        </ul>
    </x-ui.bottom-sheet>

    {{-- "Lainnya" sheet --}}
    <x-ui.bottom-sheet name="menu-lainnya" title="Menu lainnya">
        <div class="flex flex-col gap-5 pb-2">
            @if ($user)
                <div class="flex items-center gap-3 rounded-2xl bg-white p-3 ring-1 ring-line">
                    <span class="grid size-12 place-items-center rounded-full bg-accent-300 text-lg font-bold text-brand-950">{{ $initials }}</span>
                    <div class="flex min-w-0 flex-1 flex-col">
                        <span class="truncate font-bold text-brand-900">{{ $user->name }}</span>
                        @if ($canViewProfile)
                            <a href="{{ url('/dashboard/profil') }}" class="focus-ring inline-flex min-h-11 items-center self-start rounded-lg text-sm font-semibold text-brand-700">Profil & kata sandi</a>
                        @endif
                    </div>
                </div>
            @endif
            @foreach ($menu as $group)
                @php $items = array_values(array_filter($group['items'], fn ($item) => ! in_array($item['label'], ['Beranda', 'Ternak', 'QR Code']))); @endphp
                @if (count($items))
                    <div>
                        @if ($group['group'])
                            <p class="pb-2 text-sm font-bold text-ink-soft">{{ $group['group'] }}</p>
                        @endif
                        <ul class="grid grid-cols-2 gap-2">
                            @foreach ($items as $item)
                                <li>
                                    <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                                        class="focus-ring flex min-h-20 flex-col justify-center gap-1.5 rounded-2xl bg-white p-3 font-semibold text-brand-900 ring-1 ring-line aria-[current=page]:ring-2 aria-[current=page]:ring-brand-700">
                                        <x-ui.icon :name="$item['icon']" class="size-6 text-brand-700" />{{ $item['label'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endforeach
            <div x-data="pwaInstall" x-show="visible" x-cloak class="rounded-2xl bg-accent-100 p-4">
                <p class="font-bold text-brand-900">Pasang di layar HP</p>
                <p class="mb-3 text-sm text-ink-muted" x-show="!canInstall && isIos">Ketuk tombol Bagikan di Safari, lalu pilih “Tambah ke Layar Utama”.</p>
                <div class="flex gap-2">
                    <x-ui.button size="sm" icon="install" x-show="canInstall" @click="install()">Pasang aplikasi</x-ui.button>
                    <x-ui.button size="sm" variant="ghost" @click="dismiss()">Nanti saja</x-ui.button>
                </div>
            </div>
            <div class="flex flex-col gap-2">
                <a href="{{ url('/') }}" target="_blank" class="focus-ring flex min-h-12 items-center gap-2 rounded-xl px-3 font-semibold text-brand-700 hover:bg-brand-50"><x-ui.icon name="external" /> Lihat website</a>
                @if ($user)
                    <form method="post" action="{{ $logoutUrl }}" x-confirm="{{ \Illuminate\Support\Js::from($logoutConfirm) }}">
                        @csrf
                        <button type="submit" class="flex min-h-12 w-full items-center gap-2 rounded-xl px-3 font-semibold text-danger-700 hover:bg-danger-50"><x-ui.icon name="logout" /> Keluar</button>
                    </form>
                @endif
            </div>
        </div>
    </x-ui.bottom-sheet>

    <x-layout.toast-container offset :flash="session('status') ? ['message' => session('status'), 'tone' => session('status_tone', 'success')] : null" />
    <x-ui.confirm-dialog />
    @stack('modals')
    @stack('scripts')
</body>
</html>
