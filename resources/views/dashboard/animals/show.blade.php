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
        'timbang' => ['view' => 'weights', 'label' => 'Timbang', 'icon' => 'scale', 'permissions' => null],
        'kesehatan' => ['view' => 'health', 'label' => 'Kesehatan & Jadwal', 'icon' => 'syringe', 'permissions' => null],
        'booking' => ['view' => 'booking', 'label' => 'Booking & Jual', 'icon' => 'cash', 'permissions' => ['bookings.manage', 'sales.manage']],
        'foto' => ['view' => 'photos', 'label' => 'Foto', 'icon' => 'image', 'permissions' => null],
        'qr' => ['view' => 'qr', 'label' => 'QR', 'icon' => 'qr', 'permissions' => ['qr.manage']],
    ];
    $tabs = collect($tabDefinitions)
        ->filter(fn (array $tab): bool => view()->exists('dashboard.animals.tabs.'.$tab['view'])
            && ($tab['permissions'] === null || collect($tab['permissions'])->contains(fn (string $permission): bool => $user->can($permission))))
        ->all();
    $config = [
        'animalId' => $animal->id,
        'showUrl' => route('dashboard.animals.show', $animal),
        'editUrl' => route('dashboard.animals.edit', $animal),
        'listUrl' => route('dashboard.animals.index'),
        'canUpdate' => $user->can('update', $animal),
        'canDelete' => $user->can('delete', $animal),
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
        <section class="overflow-hidden rounded-card border border-brand-900/6 bg-white shadow-card" aria-labelledby="judul-ternak">
            <div class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:gap-6 sm:p-6">
                <div class="relative aspect-[4/3] w-full shrink-0 overflow-hidden rounded-xl bg-cream-200 sm:size-36 sm:aspect-square">
                    <template x-if="animal?.cover_photo?.url">
                        <img :src="animal.cover_photo.url" :srcset="animal.cover_photo.srcset" sizes="(min-width: 640px) 144px, 100vw"
                            :alt="`Foto ${animal.display_name}`" class="size-full object-cover motion-safe:animate-fade-in">
                    </template>
                    <template x-if="!animal?.cover_photo?.url">
                        <div class="grid size-full place-items-center p-6 text-brand-700/50">
                            <x-illustration :name="$animal->species->value === 'goat' ? 'goat' : 'cow'" class="h-full w-auto" />
                        </div>
                    </template>
                </div>
                <div class="flex min-w-0 flex-1 flex-col gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <template x-if="animal">
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-sm font-semibold ring-1 ring-inset" :class="toneClass(animal.status.tone)" x-text="animal.status.label"></span>
                        </template>
                        <template x-if="!animal">
                            <x-status-badge :status="$animal->status" />
                        </template>
                        <span x-show="animal && !animal.is_published" x-cloak class="inline-flex items-center gap-1 rounded-full bg-cream-200 px-3 py-1 text-sm font-semibold text-ink-muted">
                            <x-icon name="eye-off" class="size-4" /> Tidak tampil di website
                        </span>
                        <span x-show="animal?.is_qurban_eligible" x-cloak class="inline-flex items-center gap-1 rounded-full bg-accent-50 px-3 py-1 text-sm font-semibold text-accent-800 ring-1 ring-accent-200">
                            <x-icon name="star" class="size-4" /> Layak qurban
                        </span>
                    </div>
                    <h1 id="judul-ternak" class="text-2xl font-bold text-brand-900 sm:text-3xl" x-text="animal?.display_name ?? @js($animal->display_name)">{{ $animal->display_name }}</h1>
                    <p class="nums text-lg text-ink-muted">
                        <span x-text="animal ? [animal.tag_number, animal.species.label, animal.breed?.name].filter(Boolean).join(' · ') : @js($animal->tag_number.' · '.$animal->species->label())">{{ $animal->tag_number }} · {{ $animal->species->label() }}</span>
                    </p>
                    <div class="flex flex-wrap gap-x-6 gap-y-1 text-ink" x-show="animal" x-cloak>
                        <p><span class="text-ink-muted">Berat:</span> <strong class="nums" x-text="animal?.current_weight_kg ? $fmt.kg(animal.current_weight_kg) : 'Belum ditimbang'"></strong></p>
                        <p><span class="text-ink-muted">Umur:</span> <strong x-text="animal?.age_label ?? 'Tidak diketahui'"></strong></p>
                        <p><span class="text-ink-muted">QR:</span> <strong class="nums" x-text="animal?.qr_tag?.code ?? 'Belum dipasang'"></strong></p>
                    </div>
                </div>
                <div class="flex flex-col gap-2 sm:items-end">
                    @if ($config['canUpdate'])
                        <x-button variant="secondary" icon="edit" :href="route('dashboard.animals.edit', $animal)">Ubah data</x-button>
                    @endif
                    <a x-show="animal && animal.is_published && ['available', 'booked', 'sold'].includes(animal.status.value)" x-cloak
                        :href="animal?.public_url" target="_blank" rel="noopener"
                        class="focus-ring inline-flex min-h-12 items-center gap-2 rounded-control px-4 font-semibold text-brand-800 hover:bg-brand-50">
                        <x-icon name="external" class="size-5" /> Lihat di website
                    </a>
                </div>
            </div>
        </section>

        {{-- Load error --}}
        <template x-if="$store.animal.error">
            <x-alert tone="danger" title="Data ternak belum bisa dimuat">
                <span x-text="$store.animal.error"></span>
                <x-slot:actions><x-button size="sm" icon="refresh" @click="$store.animal.reload()">Coba lagi</x-button></x-slot:actions>
            </x-alert>
        </template>

        <x-tabs :tabs="collect($tabs)->map(fn ($tab) => ['label' => $tab['label'], 'icon' => $tab['icon']])->all()" id="tab-ternak" sticky>
            @foreach ($tabs as $tabKey => $tab)
                <x-tab-panel :name="$tabKey" :lazy="! in_array($tabKey, ['ringkasan'], true)">
                    @includeIf('dashboard.animals.tabs.'.$tab['view'], ['animal' => $animal, 'tabKey' => $tabKey])
                </x-tab-panel>
            @endforeach
        </x-tabs>
    </div>
@endsection
