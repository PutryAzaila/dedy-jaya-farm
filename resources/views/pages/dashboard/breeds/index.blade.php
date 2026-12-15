{{--
    Dashboard "Ras Ternak" (shell). Data: GET /api/v1/breeds?species=&q= (+ POST/PUT/DELETE),
    loaded by resources/js/pages/dashboard/breeds/index.js (Alpine component "breedsPage").
    Names and aliases here are what the search on the website understands ("PO", "limo", ...).
--}}
@php
    $user = auth()->user();
    $canCreate = $user->can('dashboard:breeds:create');
    $canUpdate = $user->can('dashboard:breeds:update');
    $canDelete = $user->can('dashboard:breeds:delete');
@endphp
@extends('layouts.dashboard', [
    'title' => 'Ras Ternak',
    'page' => 'dashboard/breeds/index',
    'back' => url('/dashboard'),
    'breadcrumbs' => [['label' => 'Beranda', 'url' => url('/dashboard')], ['label' => 'Ras Ternak', 'url' => null]],
])

@section('content')
    <div x-data="breedsPage({ canCreate: @js($canCreate) })" class="flex flex-col gap-5">
        <x-layout.page-header title="Ras Ternak" subtitle="Daftar ras sapi dan kambing, dipakai di formulir ternak dan pencarian di website.">
            @if ($canCreate)
                <x-slot:actions>
                    <x-ui.button icon="plus" @click="openCreate()">Tambah ras</x-ui.button>
                </x-slot:actions>
            @endif
        </x-layout.page-header>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,16rem)_minmax(0,1fr)] sm:items-end">
            <x-form.segmented name="species" label="Jenis ternak" hide-label :options="['cow' => ['label' => 'Sapi', 'icon' => 'cow'], 'goat' => ['label' => 'Kambing', 'icon' => 'goat']]"
                x-model="species" @change="setSpecies($event.target.value)" />
            <x-form.search name="q" id="cari-ras" label="Cari ras" placeholder="Cari nama atau nama lain ras"
                x-model="q" loading="loading" @search="q = $event.detail.q; load()" />
        </div>

        <div x-show="loading" aria-busy="true" class="flex flex-col gap-3">
            <x-ui.skeleton variant="list-item" :count="4" />
        </div>

        <template x-if="error">
            <x-ui.empty-state title="Daftar ras belum bisa dimuat" illustration="broken-fence">
                <span x-text="error"></span>
                <x-slot:actions><x-ui.button icon="refresh" @click="load()">Coba lagi</x-ui.button></x-slot:actions>
            </x-ui.empty-state>
        </template>

        <template x-if="noMatches">
            <x-ui.empty-state title="Belum ada ras" illustration="magnifier">
                <span x-text="q.trim() ? `Tidak ada ras ${speciesLabel} dengan kata “${q.trim()}”.` : `Belum ada ras ${speciesLabel} di daftar.`"></span>
                @if ($canCreate)
                    <x-slot:actions><x-ui.button icon="plus" @click="openCreate()">Tambah ras</x-ui.button></x-slot:actions>
                @endif
            </x-ui.empty-state>
        </template>

        <ul x-show="!loading && !error && items.length" x-cloak class="flex flex-col gap-3" aria-label="Daftar ras">
            <template x-for="breed in items" :key="breed.id">
                <li class="flex flex-col gap-3 rounded-card border border-brand-900/6 bg-white p-4 shadow-card sm:flex-row sm:items-center sm:gap-5">
                    <div class="flex min-w-0 flex-1 flex-col gap-1.5">
                        <p class="text-lg font-bold break-words text-brand-900" x-text="breed.name"></p>
                        <div class="flex flex-wrap items-center gap-1.5" x-show="breed.aliases.length">
                            <span class="text-sm text-ink-muted">Dicari juga sebagai</span>
                            <template x-for="alias in breed.aliases" :key="alias">
                                <span class="rounded-full bg-cream-200 px-2.5 py-0.5 text-sm font-semibold text-ink" x-text="alias"></span>
                            </template>
                        </div>
                        <p class="text-sm text-ink-muted" x-show="!breed.aliases.length">Belum ada nama lain</p>
                    </div>
                    <dl class="flex gap-5 text-sm">
                        <div>
                            <dt class="text-ink-muted">Dipakai</dt>
                            <dd class="nums font-bold text-brand-900" x-text="breed.animals_count + ' ternak'"></dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">Urutan</dt>
                            <dd class="nums font-bold text-brand-900" x-text="breed.sort_order"></dd>
                        </div>
                    </dl>
                    @if ($canUpdate || $canDelete)
                        <div class="flex flex-wrap gap-2">
                            @if ($canUpdate)
                                <x-ui.button size="sm" variant="secondary" icon="edit" @click="openEdit(breed)">Ubah</x-ui.button>
                            @endif
                            @if ($canDelete)
                                <x-ui.button size="sm" variant="ghost" icon="trash" class="text-danger-700 hover:bg-danger-50 disabled:opacity-50" x-bind:disabled="!breed.can_delete"
                                    ::aria-describedby="breed.can_delete ? null : `ras-${breed.id}-alasan`" @click="remove(breed)">Hapus</x-ui.button>
                                {{-- Visible reason (a hover title never shows on phones). --}}
                                <p x-show="!breed.can_delete" :id="`ras-${breed.id}-alasan`" class="w-full text-sm text-ink-muted"
                                    x-text="`Belum bisa dihapus: masih dipakai ${breed.animals_count} ternak. Ganti ras ternaknya dulu.`">Belum bisa dihapus: masih dipakai ternak.</p>
                            @endif
                        </div>
                    @endif
                </li>
            </template>
        </ul>

        {{-- Create / edit --}}
        <x-ui.modal name="form-ras" size="md">
            <form id="form-ras" @submit.prevent="save()" novalidate class="flex flex-col gap-5 pb-2">
                <div class="flex flex-col gap-1 pr-12">
                    <h2 class="text-xl font-bold text-brand-900" x-text="editing ? 'Ubah ras ' + editing.name : 'Tambah ras'"></h2>
                    <p class="text-ink-muted">Nama lain membantu pencarian mengenali singkatan, misalnya “PO” untuk Peranakan Ongole.</p>
                </div>
                <div x-show="!editing">
                    <x-form.segmented name="breed_species" label="Jenis ternak" :options="['cow' => 'Sapi', 'goat' => 'Kambing']" x-model="form.species" />
                </div>
                <x-form.input name="breed_name" id="breed_name" label="Nama ras" required placeholder="contoh: Peranakan Ongole" x-model="form.name" alpine-error="errors.name" />
                <x-form.input name="breed_aliases" id="breed_aliases" label="Nama lain" optional placeholder="contoh: po, ongole"
                    hint="Pisahkan dengan koma. Dipakai pencarian di website." x-model="form.aliases" alpine-error="errors.aliases" />
                <x-form.input name="breed_sort_order" id="breed_sort_order" label="Urutan" type="number" min="0" step="1" inputmode="numeric" required
                    hint="Angka kecil tampil lebih dulu di pilihan ras." x-model="form.sort_order" alpine-error="errors.sort_order" />
            </form>
            <x-slot:footer>
                <x-ui.button variant="secondary" @click="$dispatch('close-modal', 'form-ras')">Batal</x-ui.button>
                <x-ui.button type="submit" form="form-ras" icon="check" loading-when="saving">
                    <span x-text="saving ? 'Menyimpan…' : (editing ? 'Simpan perubahan' : 'Tambah ras')">Simpan</span>
                </x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>
@endsection
