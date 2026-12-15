{{--
    /dashboard/qr — QR label overview (shell). Data via /api/v1/qr-tags (+ /stats, /animal-options),
    driven by resources/js/pages/dashboard/qr/index.js (Alpine component "qrPage").
    ?aksi=buat opens the "Buat QR" sheet, ?status=terpasang|kosong preselects the filter.
--}}
@extends('layouts.dashboard', [
    'title' => 'QR Code',
    'page' => 'dashboard/qr/index',
    'breadcrumbs' => [['label' => 'Beranda', 'url' => url('/dashboard')], ['label' => 'QR Code', 'url' => null]],
])

@section('content')
<div x-data="qrPage({
        printUrl: @js(route('dashboard.qr.print')),
        openCreate: @js(request()->query('aksi') === 'buat'),
        status: @js(in_array(request()->query('status'), ['terpasang', 'kosong'], true) ? request()->query('status') : 'semua'),
    })" class="mx-auto flex w-full max-w-6xl min-w-0 flex-col gap-5 pb-28">

    <x-layout.page-header title="QR Code" subtitle="Label QR di kandang. Pembeli tinggal memindai untuk melihat data ternaknya.">
        <x-slot:actions>
            <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
                @can('dashboard:qr:create')
                    <x-ui.button icon="plus" size="lg" @click="openCreateSheet()">Buat QR</x-ui.button>
                @endcan
                @can('dashboard:qr:print')
                    <x-ui.button variant="secondary" size="lg" icon="printer" ::href="printLink(selected)" href="{{ route('dashboard.qr.print') }}">
                        <span x-text="selected.length ? `Cetak ${selected.length} label terpilih` : 'Cetak label'">Cetak label</span>
                    </x-ui.button>
                @endcan
            </div>
        </x-slot:actions>
    </x-layout.page-header>

    {{-- Main call to action: animals that buyers cannot scan yet --}}
    <template x-if="stats && stats.animals_without_tag > 0 && $store.auth.can('dashboard:qr:create') && $store.auth.can('dashboard:qr:assign')">
        <x-ui.alert tone="warn" icon="alert" title="Ada ternak yang belum punya QR">
            <span x-text="`${stats.animals_without_tag} ternak belum dipasangi QR, jadi pembeli belum bisa memindai datanya.`"></span>
            <x-slot:actions><x-ui.button icon="qr" @click="openCreateSheet('animal', true)">Pasang sekarang</x-ui.button></x-slot:actions>
        </x-ui.alert>
    </template>
    <template x-if="statsError">
        <x-ui.alert tone="danger" title="Ringkasan QR gagal dimuat">
            <x-slot:actions><x-ui.button size="sm" variant="secondary" icon="refresh" @click="loadStats()">Coba lagi</x-ui.button></x-slot:actions>
        </x-ui.alert>
    </template>

    {{-- Filters: status chips with counts, search --}}
    <section class="flex flex-col gap-3" aria-label="Saring QR">
        <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1fr)_minmax(0,24rem)] lg:items-center">
            <x-ui.scroll-row label="Tampilkan">
                <template x-for="option in filterOptions" :key="option.value">
                    <button type="button" @click="setStatus(option.value)" :aria-pressed="status === option.value"
                        class="tap focus-ring inline-flex shrink-0 items-center gap-2 rounded-full px-4 font-semibold ring-1 ring-inset transition"
                        :class="status === option.value ? 'bg-brand-800 text-white ring-brand-800' : 'bg-white text-brand-800 ring-brand-200 hover:bg-brand-50'">
                        <span x-text="option.label"></span>
                        <span class="nums rounded-full px-2 text-sm" :class="status === option.value ? 'bg-white/20' : 'bg-cream-200'" x-show="countFor(option.value) !== null" x-text="countFor(option.value)"></span>
                    </button>
                </template>
            </x-ui.scroll-row>
            <x-form.search name="q_qr" label="Cari QR" placeholder="Kode QR atau nama ternak" x-model="q" loading="loading" @search="q = $event.detail.q; reload()" />
        </div>
        <p class="max-w-2xl text-sm text-ink-muted" x-show="stats" x-cloak>
            <span x-text="`${$fmt.number(stats?.scans_last_30_days ?? 0)} kali QR dipindai dalam 30 hari terakhir.`"></span>
            <span x-show="selected.length === 0 && freeVisible > 0" x-cloak> Tandai kotak di kiri untuk mencetak beberapa label sekaligus.</span>
        </p>
        <div class="flex flex-wrap gap-2" x-show="freeVisible > 0 || selected.length > 0" x-cloak>
            <x-ui.button variant="secondary" size="sm" icon="check" x-show="freeVisible > 0" @click="selectAllFree()">Pilih semua QR kosong (<span x-text="freeVisible"></span>)</x-ui.button>
            <x-ui.button variant="ghost" size="sm" x-show="selected.length > 0" @click="selected = []">Batal pilihan</x-ui.button>
        </div>
    </section>

    {{-- List --}}
    <section aria-label="Daftar QR" aria-live="polite">
        <div x-show="loading" class="grid grid-cols-1 gap-3 lg:grid-cols-2" aria-busy="true">
            <x-ui.skeleton variant="list-item" :count="6" class="rounded-card bg-white p-4 shadow-card" />
        </div>

        <template x-if="!loading && error">
            <x-ui.empty-state title="QR gagal dimuat" illustration="broken-fence">
                <span x-text="error"></span>
                <x-slot:actions><x-ui.button icon="refresh" @click="reload()">Coba lagi</x-ui.button></x-slot:actions>
            </x-ui.empty-state>
        </template>

        <template x-if="!loading && !error && items.length === 0">
            <div>
                <template x-if="q || status !== 'semua'">
                    <x-ui.empty-state title="Tidak ada QR yang cocok" illustration="magnifier">
                        Coba kata lain, atau tampilkan semua QR.
                        <x-slot:actions><x-ui.button variant="secondary" @click="q = ''; status === 'semua' ? reload() : setStatus('semua')">Tampilkan semua</x-ui.button></x-slot:actions>
                    </x-ui.empty-state>
                </template>
                <template x-if="!q && status === 'semua'">
                    <x-ui.empty-state title="Belum ada QR" illustration="barn">
                        Buat QR pertama untuk ternak Anda. Setelah dicetak dan dipasang, pembeli bisa memindainya untuk melihat data ternak.
                        @can('dashboard:qr:create')
                            <x-slot:actions><x-ui.button icon="plus" size="lg" @click="openCreateSheet()">Buat QR pertama</x-ui.button></x-slot:actions>
                        @endcan
                    </x-ui.empty-state>
                </template>
            </div>
        </template>
        <ul x-show="!loading && items.length > 0" class="grid grid-cols-1 gap-3 lg:grid-cols-2">
            <template x-for="(tag, index) in items" :key="tag.id">
                <li class="flex min-w-0 items-stretch gap-1 rounded-card border bg-white p-2 shadow-card transition motion-safe:animate-fade-up"
                    :class="isSelected(tag.id) ? 'border-brand-600 ring-2 ring-brand-600' : 'border-brand-900/6'"
                    :style="`animation-delay:${Math.min(index, 8) * 40}ms`">
                    {{-- Whole left part = one 56px+ tap row that selects the label for printing --}}
                    <label class="group relative flex min-h-14 min-w-0 flex-1 cursor-pointer items-center gap-3 rounded-xl p-1 select-none has-[:focus-visible]:shadow-[var(--shadow-focus)]">
                        <input type="checkbox" class="peer sr-only" :checked="isSelected(tag.id)" @change="toggleSelected(tag.id)" :aria-label="`Pilih QR ${tag.code} untuk dicetak`">
                        <span class="grid size-6 shrink-0 place-items-center rounded-md bg-white ring-2 ring-inset ring-cream-400 transition group-hover:ring-brand-400 peer-checked:bg-brand-700 peer-checked:ring-brand-700 [&>svg]:scale-50 [&>svg]:opacity-0 peer-checked:[&>svg]:scale-100 peer-checked:[&>svg]:opacity-100" aria-hidden="true">
                            <x-ui.icon name="check" class="size-4 text-white transition" stroke-width="3" />
                        </span>
                        <img :src="tag.svg_url" alt="" width="64" height="64" loading="lazy" class="size-16 shrink-0 rounded-lg bg-white ring-1 ring-cream-300">
                        <span class="flex min-w-0 flex-1 flex-col">
                            <span class="font-mono text-xl font-extrabold tracking-wider text-brand-900" x-text="tag.code"></span>
                            <template x-if="tag.animal">
                                <span class="flex min-w-0 flex-col">
                                    <span class="truncate font-bold text-brand-800" x-text="tag.animal.display_name"></span>
                                    <span class="truncate text-sm text-ink-muted" x-text="[tag.animal.tag_number, tag.animal.species.label].filter(Boolean).join(' · ')"></span>
                                </span>
                            </template>
                            <template x-if="!tag.animal">
                                <span class="text-sm text-ink-muted">Belum dipasang ke ternak</span>
                            </template>
                            <span class="mt-0.5 inline-flex w-fit items-center gap-1 rounded-full px-2 py-0.5 text-xs font-bold"
                                :class="tag.animal ? 'bg-success-100 text-success-700' : 'bg-cream-200 text-ink-muted'">
                                <x-ui.icon name="check" class="size-3.5" x-show="tag.animal" />
                                <span x-text="tag.animal ? 'Terpasang' : 'Kosong'"></span>
                            </span>
                        </span>
                    </label>
                    <div class="flex shrink-0 flex-col justify-center gap-1 sm:flex-row sm:items-center">
                        <template x-if="!tag.animal && $store.auth.can('dashboard:qr:assign')">
                            <x-ui.button size="sm" icon="qr" @click="openAssignSheet(tag)">Pasang</x-ui.button>
                        </template>
                        <template x-if="tag.animal && $store.auth.can('dashboard:qr:print')">
                            <x-ui.button size="sm" variant="secondary" icon="printer" ::href="printLink([tag.id])" href="#">Cetak</x-ui.button>
                        </template>
                        <button type="button" class="tap focus-ring grid place-items-center rounded-control px-2 text-brand-800 hover:bg-brand-50" @click="openActions(tag)">
                            <x-ui.icon name="more" class="size-6" /><span class="sr-only" x-text="`Pilihan lain untuk QR ${tag.code}`"></span>
                        </button>
                    </div>
                </li>
            </template>
        </ul>

        <div class="mt-6 flex justify-center" x-show="!loading && nextUrl">
            <x-ui.button variant="secondary" size="lg" icon="chevron-down" loading-when="loadingMore" @click="more()">Muat lagi</x-ui.button>
        </div>
        <p class="mt-6 text-center text-sm text-ink-muted" x-show="!loading && !nextUrl && items.length > 0" x-text="`Semua ${total ?? items.length} QR sudah ditampilkan.`"></p>
    </section>

    {{-- How it works --}}
    <details class="group rounded-card bg-brand-50 p-4 ring-1 ring-brand-100 sm:p-5">
        <summary class="focus-ring flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 rounded-lg font-bold text-brand-900">
            <span class="flex items-center gap-2"><x-ui.icon name="info" class="size-5" /> Cara pakai QR (3 langkah)</span>
            <x-ui.icon name="chevron-down" class="size-5 transition group-open:rotate-180" />
        </summary>
        <ol class="mt-3 grid grid-cols-1 gap-3 text-ink sm:grid-cols-3">
            <li class="flex gap-3"><span class="grid size-8 shrink-0 place-items-center rounded-full bg-brand-800 font-bold text-white">1</span><span><b>Buat QR</b> untuk ternak, atau buat beberapa QR kosong sekaligus.</span></li>
            <li class="flex gap-3"><span class="grid size-8 shrink-0 place-items-center rounded-full bg-brand-800 font-bold text-white">2</span><span><b>Cetak label</b> di kertas A4 (skala 100%), laminating, lalu pasang di kandang atau kalung ternak.</span></li>
            <li class="flex gap-3"><span class="grid size-8 shrink-0 place-items-center rounded-full bg-brand-800 font-bold text-white">3</span><span><b>Pembeli memindai</b> dengan kamera HP dan langsung melihat berat, umur, dan riwayat kesehatan.</span></li>
        </ol>
        <p class="mt-3 text-sm text-ink-muted">Label bisa dipakai ulang: saat ternak terjual, QR otomatis dilepas dan bisa dipasang ke ternak lain.</p>
    </details>
    {{-- Sticky print bar for the selection --}}
    <div x-show="selected.length > 0" x-cloak
        x-transition:enter="transition ease-out duration-200 motion-reduce:transition-none" x-transition:enter-start="translate-y-full opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
        class="fixed inset-x-0 bottom-[calc(4.5rem+env(safe-area-inset-bottom))] z-30 px-4 lg:bottom-6 lg:left-72">
        <div class="mx-auto flex max-w-3xl items-center gap-3 rounded-sheet bg-brand-900 p-3 pl-5 text-white shadow-lift">
            <p class="min-w-0 flex-1 font-semibold"><span class="nums" x-text="selected.length"></span> QR dipilih</p>
            <x-ui.button variant="ghost" class="text-white hover:bg-white/10" @click="selected = []">Batal</x-ui.button>
            @can('dashboard:qr:print')
                <x-ui.button variant="accent" icon="printer" ::href="printLink(selected)" href="#"><span x-text="`Cetak ${selected.length} label`">Cetak</span></x-ui.button>
            @endcan
        </div>
    </div>

    {{-- Sheet: create --}}
    <x-ui.bottom-sheet name="qr-buat" title="Buat QR baru" size="lg">
        <div class="flex flex-col gap-5 px-5 pb-6 sm:px-6">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2" role="radiogroup" aria-label="Jenis QR">
                <button type="button" role="radio" :aria-checked="createMode === 'animal'" @click="createMode = 'animal'; searchAnimals()" x-show="$store.auth.can('dashboard:qr:assign')"
                    class="flex gap-3 rounded-card bg-white p-4 text-left ring-1 ring-inset transition focus-ring"
                    :class="createMode === 'animal' ? 'ring-2 ring-brand-700 bg-brand-50' : 'ring-cream-300'">
                    <x-ui.icon name="cow" class="size-7 shrink-0 text-brand-800" />
                    <span><b class="block text-brand-900">Untuk ternak tertentu</b><span class="text-sm text-ink-muted">QR dibuat dan langsung dipasang ke ternak yang dipilih.</span></span>
                </button>
                <button type="button" role="radio" :aria-checked="createMode === 'blank'" @click="createMode = 'blank'"
                    class="flex gap-3 rounded-card bg-white p-4 text-left ring-1 ring-inset transition focus-ring"
                    :class="createMode === 'blank' ? 'ring-2 ring-brand-700 bg-brand-50' : 'ring-cream-300'">
                    <x-ui.icon name="printer" class="size-7 shrink-0 text-brand-800" />
                    <span><b class="block text-brand-900">QR kosong untuk dicetak dulu</b><span class="text-sm text-ink-muted">Cetak beberapa label sekaligus, pasang ke ternak nanti.</span></span>
                </button>
            </div>

            <template x-if="createMode === 'animal'">
                <div class="flex flex-col gap-3">
                    @include('pages.dashboard.qr.partials.animal-picker', ['pickerId' => 'qr-buat'])
                </div>
            </template>

            <template x-if="createMode === 'blank'">
                <div class="flex flex-col gap-4">
                    <x-form.number-stepper name="qr_bulk_count" label="Mau buat berapa QR?" size="lg" :min="1" :max="50" :decimals="0" unit="label"
                        :chips="[4 => '4', 8 => '8', 12 => '12', 16 => '16']" hint="Paling banyak 50 sekaligus." x-model="bulkCount" />
                    <p class="rounded-xl bg-cream-100 p-3 text-center text-ink" x-text="bulkPreview()"></p>
                    <p class="text-center text-sm text-ink-muted">Tip: 8 label kecil muat di 1 lembar kertas A4.</p>
                    <x-ui.button size="lg" block icon="plus" loading-when="busy" @click="createBlank()"><span x-text="`Buat ${bulkCount} QR kosong`">Buat QR kosong</span></x-ui.button>
                </div>
            </template>
        </div>
    </x-ui.bottom-sheet>

    {{-- Sheet: attach a free tag to an animal --}}
    <x-ui.bottom-sheet name="qr-pasang" title="Pasang QR ke ternak" size="lg">
        <div class="flex flex-col gap-3 px-5 pb-6 sm:px-6">
            <p class="text-ink-muted" x-show="assignTag">Pilih ternak yang akan memakai QR <b class="font-mono text-brand-900" x-text="assignTag?.code"></b>.</p>
            @include('pages.dashboard.qr.partials.animal-picker', ['pickerId' => 'qr-pasang'])
        </div>
    </x-ui.bottom-sheet>

    {{-- Sheet: more actions --}}
    <x-ui.bottom-sheet name="qr-aksi" title="Pilihan untuk QR" size="md">
        <div class="flex flex-col gap-2 px-5 pb-6 sm:px-6" x-show="actionTag">
            <p class="mb-2 text-ink-muted">
                <b class="font-mono text-lg text-brand-900" x-text="actionTag?.code"></b>
                <span x-text="actionTag?.animal ? `· terpasang di ${actionTag.animal.display_name}` : '· belum dipasang'"></span>
            </p>
            <a x-show="$store.auth.can('dashboard:qr:print')" :href="actionTag ? printLink([actionTag.id]) : '#'" class="tap flex items-center gap-3 rounded-xl bg-white px-4 font-semibold text-brand-900 ring-1 ring-inset ring-cream-300 hover:bg-brand-50 focus-ring"><x-ui.icon name="printer" /> Cetak label QR ini</a>
            <a x-show="$store.auth.can('dashboard:qr:print')" :href="actionTag?.download_png_url" download class="tap flex items-center gap-3 rounded-xl bg-white px-4 font-semibold text-brand-900 ring-1 ring-inset ring-cream-300 hover:bg-brand-50 focus-ring"><x-ui.icon name="download" /> Simpan gambar QR (PNG)</a>
            <button type="button" @click="copyLink(actionTag)" class="tap flex items-center gap-3 rounded-xl bg-white px-4 text-left font-semibold text-brand-900 ring-1 ring-inset ring-cream-300 hover:bg-brand-50 focus-ring"><x-ui.icon name="share" /> Salin alamat QR</button>
            <template x-if="actionTag?.animal">
                <div class="flex flex-col gap-2">
                    <a :href="actionTag.animal.dashboard_url" class="tap flex items-center gap-3 rounded-xl bg-white px-4 font-semibold text-brand-900 ring-1 ring-inset ring-cream-300 hover:bg-brand-50 focus-ring"><x-ui.icon name="cow" /> Buka data ternak</a>
                    <a :href="actionTag.animal.public_url" target="_blank" rel="noopener" class="tap flex items-center gap-3 rounded-xl bg-white px-4 font-semibold text-brand-900 ring-1 ring-inset ring-cream-300 hover:bg-brand-50 focus-ring"><x-ui.icon name="external" /> Lihat halaman yang dibuka pembeli</a>
                    <button type="button" x-show="$store.auth.can('dashboard:qr:assign')" @click="openAssignSheet(actionTag)" class="tap flex items-center gap-3 rounded-xl bg-white px-4 text-left font-semibold text-brand-900 ring-1 ring-inset ring-cream-300 hover:bg-brand-50 focus-ring"><x-ui.icon name="refresh" /> Pindahkan ke ternak lain</button>
                    <button type="button" x-show="$store.auth.can('dashboard:qr:release')" @click="release(actionTag)" class="tap flex items-center gap-3 rounded-xl bg-white px-4 text-left font-semibold text-danger-700 ring-1 ring-inset ring-cream-300 hover:bg-danger-50 focus-ring"><x-ui.icon name="x" /> Lepas dari ternak</button>
                </div>
            </template>
            <template x-if="actionTag && !actionTag.animal">
                <div class="flex flex-col gap-2">
                    <button type="button" x-show="$store.auth.can('dashboard:qr:assign')" @click="openAssignSheet(actionTag)" class="tap flex items-center gap-3 rounded-xl bg-white px-4 text-left font-semibold text-brand-900 ring-1 ring-inset ring-cream-300 hover:bg-brand-50 focus-ring"><x-ui.icon name="qr" /> Pasang ke ternak</button>
                    <button type="button" x-show="$store.auth.can('dashboard:qr:delete')" @click="remove(actionTag)" class="tap flex items-center gap-3 rounded-xl bg-white px-4 text-left font-semibold text-danger-700 ring-1 ring-inset ring-cream-300 hover:bg-danger-50 focus-ring"><x-ui.icon name="trash" /> Hapus QR (hanya jika belum pernah dipakai)</button>
                </div>
            </template>
        </div>
    </x-ui.bottom-sheet>
</div>
@endsection
