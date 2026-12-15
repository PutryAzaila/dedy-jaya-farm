{{--
    Animal detail shell /dashboard/ternak/{animal}. Data: GET /api/v1/animals/{id} → Alpine.store('animal')
    (resources/js/pages/dashboard/animals/show.js). Tab panels are module-owned partials:
      dashboard.animals.tabs.summary   (ANIMALS)   tab "ringkasan"
      dashboard.animals.tabs.weights   (RECORDS)   tab "timbang"
      dashboard.animals.tabs.health    (RECORDS)   tab "kesehatan"
      dashboard.animals.tabs.booking   (BOOKINGS)  tab "booking"
      dashboard.animals.tabs.photos    (ANIMALS)   tab "foto"
      dashboard.animals.tabs.qr        (QR)        tab "qr"
    A tab only appears when its partial exists (and the user may use it). Each partial receives
    $animal (Animal model, shell data only) and $tabKey. JS for a tab: resources/js/pages/dashboard/animals/tabs/<name>.js
    exporting default function init(Alpine, ctx) with ctx = { animalId, store, reload, api, config }.
--}}
@php
    $user = auth()->user();
    $tabDefinitions = [
        'ringkasan' => ['view' => 'summary', 'label' => 'Ringkasan', 'icon' => 'info', 'permissions' => null],
        'timbang' => ['view' => 'weights', 'label' => 'Timbang', 'icon' => 'scale', 'permissions' => ['dashboard:weights:view']],
        'kesehatan' => ['view' => 'health', 'label' => 'Kesehatan', 'icon' => 'syringe', 'permissions' => ['dashboard:health:view']],
        'booking' => ['view' => 'booking', 'label' => 'Jual', 'icon' => 'cash', 'permissions' => ['dashboard:bookings:view', 'dashboard:sales:view']],
        'foto' => ['view' => 'photos', 'label' => 'Foto', 'icon' => 'image', 'permissions' => null],
        'qr' => ['view' => 'qr', 'label' => 'QR', 'icon' => 'qr', 'permissions' => ['dashboard:qr:view']],
    ];
    $tabs = collect($tabDefinitions)
        ->filter(fn (array $tab): bool => view()->exists('pages.dashboard.animals.tabs.'.$tab['view'])
            && ($tab['permissions'] === null || collect($tab['permissions'])->contains(fn (string $permission): bool => $user->can($permission))))
        ->all();
    $canRecord = $animal->status->value !== 'archived' && $animal->status->value !== 'sold';
    $animalQuickActions = collect([
        ['label' => 'Catat timbang', 'icon' => 'scale', 'href' => route('dashboard.records.weigh', ['ternak' => $animal->id]), 'show' => $canRecord && $user->can('dashboard:weights:create')],
        ['label' => 'Catat kesehatan', 'icon' => 'syringe', 'href' => route('dashboard.records.health', ['ternak' => $animal->id]), 'show' => $canRecord && $user->can('dashboard:health:create')],
        ['label' => 'Booking / Jual', 'icon' => 'cash', 'href' => '#booking', 'show' => isset($tabs['booking'])],
        ['label' => 'QR', 'icon' => 'qr', 'href' => '#qr', 'show' => isset($tabs['qr'])],
    ])->where('show', true)->values();
    $config = [
        'animalId' => $animal->id,
        'showUrl' => route('dashboard.animals.show', $animal),
        'editUrl' => route('dashboard.animals.edit', $animal),
        'listUrl' => route('dashboard.animals.index'),
        'canUpdate' => $user->can('update', $animal),
        'canDelete' => $user->can('delete', $animal),
        'canManagePhotos' => $user->can('dashboard:animal-photos:manage'),
        'archiveReasons' => $archiveReasons,
    ];
@endphp
@extends('layouts.dashboard', [
    'title' => $animal->display_name,
    'page' => 'dashboard/animals/show',
    'back' => route('dashboard.animals.index'),
    'breadcrumbs' => [
        ['label' => 'Ternak', 'url' => route('dashboard.animals.index')],
        ['label' => $animal->display_name, 'url' => null],
    ],
])

@section('content')
    <script type="application/json" id="animal-show-config">@json($config)</script>

    <div x-data="animalShow" class="flex flex-col gap-6">
        {{-- Header --}}
        <section class="rounded-card border border-brand-900/6 bg-white shadow-card" aria-labelledby="judul-ternak">
            <div class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:gap-6 sm:p-6">
                <div class="flex min-w-0 flex-1 items-center gap-4">
                    <div class="relative size-20 shrink-0 overflow-hidden rounded-xl bg-cream-200 sm:size-36">
                        <template x-if="animal?.cover_photo?.url">
                            <img :src="animal.cover_photo.url" :srcset="animal.cover_photo.srcset" sizes="(min-width: 640px) 144px, 80px"
                                :alt="`Foto ${animal.display_name}`" class="size-full object-cover motion-safe:animate-fade-in">
                        </template>
                        <template x-if="!animal?.cover_photo?.url">
                            <div class="grid size-full place-items-center p-3 text-brand-700/50 sm:p-6">
                                <x-ui.illustration :name="$animal->species->value === 'goat' ? 'goat' : 'cow'" class="h-full w-auto" />
                                @if ($config['canManagePhotos'])
                                    <a href="#foto" class="focus-ring absolute inset-0 flex items-end"><span class="w-full bg-brand-900/85 py-1 text-center text-xs font-semibold text-white">Tambah foto</span></a>
                                @endif
                            </div>
                        </template>
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col gap-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <template x-if="animal">
                                <span class="inline-flex items-center rounded-full px-3 py-1 text-sm font-semibold ring-1 ring-inset" :class="toneClass(animal.status.tone)" x-text="animal.status.label"></span>
                            </template>
                            <template x-if="!animal">
                                <x-animal.status-badge :status="$animal->status" />
                            </template>
                            <span x-show="animal && !animal.is_published" x-cloak class="inline-flex items-center gap-1 rounded-full bg-cream-200 px-3 py-1 text-sm font-semibold text-ink-muted">
                                <x-ui.icon name="eye-off" class="size-4" /> Tidak tampil di website
                            </span>
                            <span x-show="animal?.is_qurban_eligible" x-cloak class="inline-flex items-center gap-1 rounded-full bg-accent-50 px-3 py-1 text-sm font-semibold text-accent-800 ring-1 ring-accent-200">
                                <x-ui.icon name="star" class="size-4" /> Layak qurban
                            </span>
                        </div>
                        <h1 id="judul-ternak" class="text-2xl font-bold break-words text-brand-900 sm:text-3xl" x-text="animal?.display_name ?? @js($animal->display_name)">{{ $animal->display_name }}</h1>
                        <p class="nums text-base break-words text-ink-muted sm:text-lg">
                            <span x-text="animal ? [animal.tag_number, animal.species.label, animal.breed?.name].filter(Boolean).join(' · ') : @js($animal->tag_number.' · '.$animal->species->label())">{{ $animal->tag_number }} · {{ $animal->species->label() }}</span>
                        </p>
                        <p class="text-ink" x-show="animal" x-cloak>
                            <strong class="nums" x-text="animal?.current_weight_kg ? $fmt.kg(animal.current_weight_kg) : 'Belum ditimbang'"></strong>
                            <span class="text-ink-muted"> · </span><span x-text="animal?.age_label ?? 'Umur belum diketahui'"></span>
                            <span class="text-ink-muted"> · QR </span><span class="nums" x-text="animal?.qr_tag?.code ?? 'belum dipasang'"></span>
                        </p>
                    </div>
                </div>
                <div class="flex flex-col gap-2 sm:items-end">
                    @if ($config['canUpdate'])
                        <x-ui.button variant="secondary" icon="edit" :href="route('dashboard.animals.edit', $animal)">Ubah data</x-ui.button>
                    @endif
                    <a x-show="animal && animal.is_published && ['available', 'booked', 'sold'].includes(animal.status.value)" x-cloak
                        :href="animal?.public_url" target="_blank" rel="noopener"
                        class="focus-ring inline-flex min-h-12 items-center gap-2 rounded-control px-4 font-semibold text-brand-800 hover:bg-brand-50">
                        <x-ui.icon name="external" class="size-5" /> Lihat di website
                    </a>
                </div>
            </div>
            @if ($animalQuickActions->isNotEmpty())
                <nav aria-label="Aksi cepat" class="grid grid-cols-2 gap-2 border-t border-line p-3 sm:grid-cols-4 sm:p-4">
                    @foreach ($animalQuickActions as $action)
                        <a href="{{ $action['href'] }}" class="focus-ring flex min-h-14 min-w-0 items-center justify-center gap-2 rounded-control bg-brand-50 px-3 text-center font-semibold text-brand-900 transition hover:bg-brand-100">
                            <x-ui.icon :name="$action['icon']" class="size-5 shrink-0 text-brand-700" /><span class="min-w-0 break-words">{{ $action['label'] }}</span>
                        </a>
                    @endforeach
                </nav>
            @endif
        </section>

        {{-- Load error --}}
        <template x-if="$store.animal.error">
            <x-ui.alert tone="danger" title="Data ternak belum bisa dimuat">
                <span x-text="$store.animal.error"></span>
                <x-slot:actions><x-ui.button size="sm" icon="refresh" @click="$store.animal.reload()">Coba lagi</x-ui.button></x-slot:actions>
            </x-ui.alert>
        </template>

        <x-ui.tabs :tabs="collect($tabs)->map(fn ($tab) => ['label' => $tab['label'], 'icon' => $tab['icon']])->all()" id="tab-ternak" sticky>
            @foreach ($tabs as $tabKey => $tab)
                <x-ui.tab-panel :name="$tabKey" :lazy="! in_array($tabKey, ['ringkasan'], true)">
                    @includeIf('pages.dashboard.animals.tabs.'.$tab['view'], ['animal' => $animal, 'tabKey' => $tabKey])
                </x-ui.tab-panel>
            @endforeach
        </x-ui.tabs>
    </div>
@endsection
