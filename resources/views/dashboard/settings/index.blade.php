{{--
    /dashboard/pengaturan (shell, dashboard:settings:view; saving needs dashboard:settings:update). Tabs map to App\Enums\SettingsGroup; data via
    GET /api/v1/settings and PUT /api/v1/settings/{group} (resources/js/pages/dashboard/settings.js).
--}}
@php
    $readOnly = ! auth()->user()->can('dashboard:settings:update');
    $tabs = collect(\App\Enums\SettingsGroup::cases())->mapWithKeys(fn ($group) => [$group->value => [
        'label' => $group->label(),
        'icon' => match ($group) {
            \App\Enums\SettingsGroup::Profile => 'leaf',
            \App\Enums\SettingsGroup::Contact => 'whatsapp',
            \App\Enums\SettingsGroup::Home => 'home',
            \App\Enums\SettingsGroup::PublicUrl => 'qr',
            \App\Enums\SettingsGroup::Booking => 'calendar',
        },
    ]])->all();
@endphp
@extends('layouts.dashboard', [
    'title' => 'Pengaturan',
    'page' => 'dashboard/settings',
    'back' => url('/dashboard'),
    'hideTabBar' => true,
    'breadcrumbs' => [['label' => 'Beranda', 'url' => url('/dashboard')], ['label' => 'Pengaturan']],
])

@section('content')
    <div x-data="settingsPage" class="flex flex-col gap-6">
        <x-page-header title="Pengaturan" subtitle="Atur nama peternakan, kontak, tampilan website, dan alamat QR. Setiap bagian disimpan sendiri-sendiri." />

        <div x-show="loading" class="flex flex-col gap-4" aria-busy="true">
            <div class="flex gap-2 overflow-hidden"><x-skeleton class="h-11 w-36 rounded-xl" :count="4" :label="false" /></div>
            <x-skeleton variant="card" :count="2" />
        </div>

        <template x-if="!loading && loadError">
            <x-card>
                <x-empty-state title="Pengaturan gagal dimuat" illustration="broken-fence" compact>
                    Periksa sinyal internet Anda, lalu coba lagi.
                    <x-slot:actions><x-button icon="refresh" @click="load()">Coba lagi</x-button></x-slot:actions>
                </x-empty-state>
            </x-card>
        </template>

        @if ($readOnly)
            <x-alert tone="info" title="Hanya bisa dilihat">Anda bisa melihat pengaturan, tetapi tidak bisa mengubahnya. Minta pemilik jika ada yang perlu diganti.</x-alert>
        @endif

        <div x-show="!loading && !loadError" x-cloak>
            <x-tabs :tabs="$tabs" id="pengaturan" sticky>
                <x-tab-panel name="profil" class="max-w-2xl"><fieldset class="min-w-0" @disabled($readOnly)>@include('dashboard.settings.tabs.profile')</fieldset></x-tab-panel>
                <x-tab-panel name="kontak" class="max-w-2xl"><fieldset class="min-w-0" @disabled($readOnly)>@include('dashboard.settings.tabs.contact')</fieldset></x-tab-panel>
                <x-tab-panel name="beranda" class="max-w-2xl"><fieldset class="min-w-0" @disabled($readOnly)>@include('dashboard.settings.tabs.home')</fieldset></x-tab-panel>
                <x-tab-panel name="alamat-web-qr" class="max-w-2xl"><fieldset class="min-w-0" @disabled($readOnly)>@include('dashboard.settings.tabs.public-url')</fieldset></x-tab-panel>
                <x-tab-panel name="booking" class="max-w-2xl"><fieldset class="min-w-0" @disabled($readOnly)>@include('dashboard.settings.tabs.booking')</fieldset></x-tab-panel>
            </x-tabs>
        </div>
    </div>
@endsection
