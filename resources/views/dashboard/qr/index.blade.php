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
    })" class="flex flex-col gap-6 pb-28">

    <x-page-header title="QR Code" subtitle="Label QR di kandang. Pembeli tinggal memindai untuk melihat data ternaknya.">
        <x-slot:actions>
            <div class="flex flex-col gap-2 sm:flex-row">
                <x-button icon="plus" size="lg" @click="openCreateSheet()">Buat QR</x-button>
                <x-button variant="secondary" size="lg" icon="printer" ::href="printLink()" href="{{ route('dashboard.qr.print') }}">Cetak label</x-button>
            </div>
        </x-slot:actions>
    </x-page-header>

    {{-- Stats --}}
    <section aria-label="Ringkasan QR" class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <template x-if="stats === null && !statsError">
            <div class="contents" aria-busy="true"><x-skeleton variant="stat" :count="4" /></div>
        </template>
        <template x-if="stats !== null">
            <div class="contents">
                <template x-for="(tile, index) in statTiles()" :key="tile.key">
                    <button type="button" @click="tile.filter && setStatus(tile.filter)"
                        class="flex flex-col gap-2 rounded-card border border-brand-900/6 bg-white p-4 text-left shadow-card transition focus-ring motion-safe:animate-fade-up sm:p-5"
                        :class="tile.filter && status === tile.filter ? 'ring-2 ring-brand-600' : (tile.filter ? 'hover-lift' : 'cursor-default')"
                        :style="`animation-delay:${index * 60}ms`">
                        <span class="flex items-center gap-2 text-sm font-semibold text-ink-muted">
                            <span class="grid size-9 place-items-center rounded-xl" :class="tile.tone">
                                <x-icon name="qr" class="size-5" x-show="tile.icon === 'qr'" />
                                <x-icon name="check-circle" class="size-5" x-show="tile.icon === 'check'" />
                                <x-icon name="tag" class="size-5" x-show="tile.icon === 'tag'" />
                                <x-icon name="eye" class="size-5" x-show="tile.icon === 'eye'" />
                            </span>
                            <span x-text="tile.label"></span>
                        </span>
                        <span class="nums text-3xl font-extrabold text-brand-900" x-text="$fmt.number(tile.value)"></span>
                        <span class="text-sm text-ink-muted" x-text="tile.hint"></span>
                    </button>
                </template>
            </div>
        </template>
        <template x-if="statsError">
            <div class="col-span-full"><x-alert tone="danger" title="Ringkasan gagal dimuat">
                <x-slot:actions><x-button size="sm" variant="secondary" icon="refresh" @click="loadStats()">Coba lagi</x-button></x-slot:actions>
            </x-alert></div>
        </template>
    </section>

    {{-- Animals still without a tag --}}
    <template x-if="stats && stats.animals_without_tag > 0">
        <x-alert tone="warn" icon="alert" title="Ada ternak yang belum punya QR">
            <span x-text="`${stats.animals_without_tag} ternak tersedia belum dipasangi QR. Pembeli tidak bisa memindai datanya.`"></span>
            <x-slot:actions><x-button size="sm" icon="qr" @click="openCreateSheet('animal', true)">Pasang sekarang</x-button></x-slot:actions>
        </x-alert>
    </template>

    {{-- How it works --}}
    <details class="group rounded-card bg-brand-50 p-4 ring-1 ring-brand-100 sm:p-5">
        <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 font-bold text-brand-900 focus-ring rounded-lg">
            <span class="flex items-center gap-2"><x-icon name="info" class="size-5" /> Cara pakai QR (3 langkah)</span>
            <x-icon name="chevron-down" class="size-5 transition group-open:rotate-180" />
        </summary>
        <ol class="mt-3 grid grid-cols-1 gap-3 text-ink sm:grid-cols-3">
            <li class="flex gap-3"><span class="grid size-8 shrink-0 place-items-center rounded-full bg-brand-800 font-bold text-white">1</span><span><b>Buat QR</b> untuk ternak, atau buat beberapa QR kosong sekaligus.</span></li>
            <li class="flex gap-3"><span class="grid size-8 shrink-0 place-items-center rounded-full bg-brand-800 font-bold text-white">2</span><span><b>Cetak label</b>, lalu laminating supaya tahan hujan, dan pasang di kandang atau kalung ternak.</span></li>
            <li class="flex gap-3"><span class="grid size-8 shrink-0 place-items-center rounded-full bg-brand-800 font-bold text-white">3</span><span><b>Pembeli memindai</b> dengan kamera HP dan langsung melihat berat, umur, dan riwayat kesehatan.</span></li>
        </ol>
        <p class="mt-3 text-sm text-ink-muted">Label bisa dipakai ulang: saat ternak terjual, QR otomatis dilepas dan bisa dipasang ke ternak lain.</p>
    </details>

    {{-- Filters --}}
    <section class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between" aria-label="Saring QR">
        <div class="flex gap-2 overflow-x-auto scrollbar-none" role="group" aria-label="Tampilkan">
            <template x-for="option in filterOptions" :key="option.value">
                <button type="button" @click="setStatus(option.value)" :aria-pressed="status === option.value"
                    class="tap inline-flex shrink-0 items-center gap-2 rounded-full px-4 font-semibold ring-1 ring-inset transition focus-ring"
                    :class="status === option.value ? 'bg-brand-800 text-white ring-brand-800' : 'bg-white text-brand-800 ring-brand-200 hover:bg-brand-50'">
                    <span x-text="option.label"></span>
                    <span class="nums rounded-full px-2 text-sm" :class="status === option.value ? 'bg-white/20' : 'bg-cream-200'" x-show="countFor(option.value) !== null" x-text="countFor(option.value)"></span>
                </button>
            </template>
        </div>
        <label class="relative block sm:w-80">
            <span class="sr-only">Cari QR</span>
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-ink-soft" />
            <input type="search" x-model="q" @input.debounce.350ms="reload()" placeholder="Cari kode QR atau nama ternak"
                class="min-h-12 w-full rounded-control border-0 bg-white pr-4 pl-12 text-base shadow-sm ring-1 ring-inset ring-cream-300 focus:ring-2 focus:ring-brand-600 focus:outline-none">
        </label>
    </section>

    {{-- List --}}
    <section aria-label="Daftar QR" aria-live="polite">
        <div x-show="loading" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3" aria-busy="true">
            <x-skeleton variant="list-item" :count="6" class="rounded-card bg-white p-4 shadow-card" />
        </div>

        <template x-if="!loading && error">
            <x-empty-state title="QR gagal dimuat" illustration="broken-fence">
                <span x-text="error"></span>
                <x-slot:actions><x-button icon="refresh" @click="reload()">Coba lagi</x-button></x-slot:actions>
            </x-empty-state>
        </template>

        <template x-if="!loading && !error && items.length === 0">
            <div>
                <template x-if="q || status !== 'semua'">
                    <x-empty-state title="Tidak ada QR yang cocok" illustration="magnifier">
                        Coba kata lain, atau tampilkan semua QR.
                        <x-slot:actions><x-button variant="secondary" @click="q = ''; setStatus('semua')">Tampilkan semua</x-button></x-slot:actions>
                    </x-empty-state>
                </template>
                <template x-if="!q && status === 'semua'">
                    <x-empty-state title="Belum ada QR" illustration="barn">
                        Buat QR pertama untuk ternak Anda. Setelah dicetak dan dipasang, pembeli bisa memindainya untuk melihat data ternak.
                        <x-slot:actions><x-button icon="plus" size="lg" @click="openCreateSheet()">Buat QR pertama</x-button></x-slot:actions>
                    </x-empty-state>
                </template>
            </div>
        </template>

        <ul x-show="!loading && items.length > 0" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <template x-for="(tag, index) in items" :key="tag.id">
                <li class="flex flex-col gap-4 rounded-card border bg-white p-4 shadow-card transition motion-safe:animate-fade-up"
                    :class="isSelected(tag.id) ? 'border-brand-600 ring-2 ring-brand-600' : 'border-brand-900/6'"
                    :style="`animation-delay:${Math.min(index, 8) * 40}ms`">
                    <div class="flex gap-4">
                        <img :src="tag.svg_url" :alt="`Gambar QR ${tag.code}`" width="96" height="96" loading="lazy"
                            class="size-24 shrink-0 rounded-xl bg-white ring-1 ring-cream-300">
                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <div class="flex items-start justify-between gap-2">
                                <p class="font-mono text-2xl font-extrabold tracking-wider text-brand-900" x-text="tag.code"></p>
                                <label class="tap -m-2 grid shrink-0 cursor-pointer place-items-center rounded-xl p-2 focus-within:ring-2 focus-within:ring-brand-600" :title="`Pilih ${tag.code} untuk dicetak`">
                                    <span class="sr-only" x-text="`Pilih QR ${tag.code} untuk dicetak`"></span>
                                    <input type="checkbox" class="size-6 rounded-md accent-brand-800" :checked="isSelected(tag.id)" @change="toggleSelected(tag.id)">
                                </label>
                            </div>
                            <template x-if="tag.animal">
                                <div class="flex flex-col">
                                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-success-100 px-2.5 py-0.5 text-sm font-bold text-success-700"><x-icon name="check" class="size-4" /> Terpasang</span>
                                    <a :href="tag.animal.dashboard_url" class="mt-1 truncate font-bold text-brand-800 underline-offset-2 hover:underline focus-ring rounded" x-text="tag.animal.display_name"></a>
                                    <span class="truncate text-sm text-ink-muted" x-text="[tag.animal.tag_number, tag.animal.species.label, tag.animal.breed].filter(Boolean).join(' · ')"></span>
                                </div>
                            </template>
                            <template x-if="!tag.animal">
                                <div class="flex flex-col">
                                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-cream-200 px-2.5 py-0.5 text-sm font-bold text-ink-muted"><x-icon name="tag" class="size-4" /> Kosong</span>
                                    <span class="mt-1 text-sm text-ink-muted">Belum dipasang ke ternak.</span>
                                </div>
                            </template>
                        </div>
                    </div>
                    <p class="flex items-center gap-2 text-sm text-ink-muted">
                        <x-icon name="eye" class="size-4" />
                        <span x-text="scanText(tag)"></span>
                    </p>
                    <p x-show="tag.label_note" class="rounded-lg bg-cream-100 px-3 py-2 text-sm text-ink" x-text="tag.label_note"></p>
                    <div class="mt-auto flex gap-2">
                        <template x-if="!tag.animal">
                            <x-button class="flex-1" icon="qr" @click="openAssignSheet(tag)">Pasang ke ternak</x-button>
                        </template>
                        <template x-if="tag.animal">
                            <x-button class="flex-1" variant="secondary" icon="printer" ::href="printLink([tag.id])" href="#">Cetak label</x-button>
                        </template>
                        <x-button variant="ghost" icon="more" @click="openActions(tag)"><span class="sr-only sm:not-sr-only">Lainnya</span></x-button>
                    </div>
                </li>
            </template>
        </ul>

        <div class="mt-6 flex justify-center" x-show="!loading && nextUrl">
            <x-button variant="secondary" size="lg" icon="chevron-down" loading-when="loadingMore" @click="more()">Muat lagi</x-button>
        </div>
        <p class="mt-6 text-center text-sm text-ink-muted" x-show="!loading && !nextUrl && items.length > 0" x-text="`Semua ${total ?? items.length} QR sudah ditampilkan.`"></p>
    </section>

    {{-- Sticky print bar for the selection --}}
    <div x-show="selected.length > 0" x-cloak
        x-transition:enter="transition ease-out duration-200 motion-reduce:transition-none" x-transition:enter-start="translate-y-full opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
        class="fixed inset-x-0 bottom-[calc(4.5rem+env(safe-area-inset-bottom))] z-30 px-4 lg:bottom-6 lg:left-72">
        <div class="mx-auto flex max-w-3xl items-center gap-3 rounded-sheet bg-brand-900 p-3 pl-5 text-white shadow-lift">
            <p class="flex-1 font-semibold"><span class="nums" x-text="selected.length"></span> QR dipilih</p>
            <x-button variant="ghost" class="text-white hover:bg-white/10" @click="selected = []">Batal</x-button>
            <x-button variant="accent" icon="printer" ::href="printLink(selected)" href="#">Cetak</x-button>
        </div>
    </div>

    {{-- Sheet: create --}}
    <x-bottom-sheet name="qr-buat" title="Buat QR baru" size="lg">
        <div class="flex flex-col gap-5 px-5 pb-6 sm:px-6">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2" role="radiogroup" aria-label="Jenis QR">
                <button type="button" role="radio" :aria-checked="createMode === 'animal'" @click="createMode = 'animal'; searchAnimals()"
                    class="flex gap-3 rounded-card bg-white p-4 text-left ring-1 ring-inset transition focus-ring"
                    :class="createMode === 'animal' ? 'ring-2 ring-brand-700 bg-brand-50' : 'ring-cream-300'">
                    <x-icon name="cow" class="size-7 shrink-0 text-brand-800" />
                    <span><b class="block text-brand-900">Untuk ternak tertentu</b><span class="text-sm text-ink-muted">QR dibuat dan langsung dipasang ke ternak yang dipilih.</span></span>
                </button>
                <button type="button" role="radio" :aria-checked="createMode === 'blank'" @click="createMode = 'blank'"
                    class="flex gap-3 rounded-card bg-white p-4 text-left ring-1 ring-inset transition focus-ring"
                    :class="createMode === 'blank' ? 'ring-2 ring-brand-700 bg-brand-50' : 'ring-cream-300'">
                    <x-icon name="printer" class="size-7 shrink-0 text-brand-800" />
                    <span><b class="block text-brand-900">QR kosong untuk dicetak dulu</b><span class="text-sm text-ink-muted">Cetak beberapa label sekaligus, pasang ke ternak nanti.</span></span>
                </button>
            </div>

            <template x-if="createMode === 'animal'">
                <div class="flex flex-col gap-3">
                    @include('dashboard.qr.partials.animal-picker')
                </div>
            </template>

            <template x-if="createMode === 'blank'">
                <div class="flex flex-col gap-4">
                    <p class="font-semibold text-brand-900">Mau buat berapa QR?</p>
                    <div class="flex items-center justify-center gap-4">
                        <x-button variant="secondary" size="lg" icon="minus" @click="bulkCount = Math.max(1, bulkCount - 1)" ::disabled="bulkCount <= 1"><span class="sr-only">Kurangi</span></x-button>
                        <label class="sr-only" for="qr-bulk-count">Jumlah QR</label>
                        <input id="qr-bulk-count" type="number" inputmode="numeric" min="1" max="50" x-model.number="bulkCount"
                            class="nums h-14 w-24 rounded-control border-0 bg-white text-center text-3xl font-extrabold ring-1 ring-inset ring-cream-300 focus:ring-2 focus:ring-brand-600 focus:outline-none">
                        <x-button variant="secondary" size="lg" icon="plus" @click="bulkCount = Math.min(50, bulkCount + 1)" ::disabled="bulkCount >= 50"><span class="sr-only">Tambah</span></x-button>
                    </div>
                    <div class="flex flex-wrap justify-center gap-2">
                        <template x-for="preset in [4, 8, 10, 20]" :key="preset">
                            <button type="button" class="tap rounded-full bg-white px-4 font-semibold ring-1 ring-inset ring-brand-200 focus-ring" :class="bulkCount === preset && 'bg-brand-800 text-white ring-brand-800'" @click="bulkCount = preset" x-text="preset"></button>
                        </template>
                    </div>
                    <p class="rounded-xl bg-cream-100 p-3 text-center text-ink" x-text="bulkPreview()"></p>
                    <p class="text-center text-sm text-ink-muted">Tip: 8 label kecil muat di 1 lembar kertas A4.</p>
                    <x-button size="lg" block icon="plus" loading-when="busy" @click="createBlank()"><span x-text="`Buat ${bulkCount} QR kosong`">Buat QR kosong</span></x-button>
                </div>
            </template>
        </div>
    </x-bottom-sheet>

    {{-- Sheet: attach a free tag to an animal --}}
    <x-bottom-sheet name="qr-pasang" title="Pasang QR ke ternak" size="lg">
        <div class="flex flex-col gap-3 px-5 pb-6 sm:px-6">
            <p class="text-ink-muted" x-show="assignTag">Pilih ternak yang akan memakai QR <b class="font-mono text-brand-900" x-text="assignTag?.code"></b>.</p>
            @include('dashboard.qr.partials.animal-picker')
        </div>
    </x-bottom-sheet>

    {{-- Sheet: more actions --}}
    <x-bottom-sheet name="qr-aksi" title="Pilihan untuk QR" size="md">
        <div class="flex flex-col gap-2 px-5 pb-6 sm:px-6" x-show="actionTag">
            <p class="mb-2 text-ink-muted">
                <b class="font-mono text-lg text-brand-900" x-text="actionTag?.code"></b>
                <span x-text="actionTag?.animal ? `· terpasang di ${actionTag.animal.display_name}` : '· belum dipasang'"></span>
            </p>
            <a :href="actionTag ? printLink([actionTag.id]) : '#'" class="tap flex items-center gap-3 rounded-xl bg-white px-4 font-semibold text-brand-900 ring-1 ring-inset ring-cream-300 hover:bg-brand-50 focus-ring"><x-icon name="printer" /> Cetak label QR ini</a>
            <a :href="actionTag?.download_png_url" download class="tap flex items-center gap-3 rounded-xl bg-white px-4 font-semibold text-brand-900 ring-1 ring-inset ring-cream-300 hover:bg-brand-50 focus-ring"><x-icon name="download" /> Simpan gambar QR (PNG)</a>
            <button type="button" @click="copyLink(actionTag)" class="tap flex items-center gap-3 rounded-xl bg-white px-4 text-left font-semibold text-brand-900 ring-1 ring-inset ring-cream-300 hover:bg-brand-50 focus-ring"><x-icon name="share" /> Salin alamat QR</button>
            <template x-if="actionTag?.animal">
                <div class="flex flex-col gap-2">
                    <a :href="actionTag.animal.public_url" target="_blank" rel="noopener" class="tap flex items-center gap-3 rounded-xl bg-white px-4 font-semibold text-brand-900 ring-1 ring-inset ring-cream-300 hover:bg-brand-50 focus-ring"><x-icon name="external" /> Lihat halaman yang dibuka pembeli</a>
                    <button type="button" @click="openAssignSheet(actionTag)" class="tap flex items-center gap-3 rounded-xl bg-white px-4 text-left font-semibold text-brand-900 ring-1 ring-inset ring-cream-300 hover:bg-brand-50 focus-ring"><x-icon name="refresh" /> Pindahkan ke ternak lain</button>
                    <button type="button" @click="release(actionTag)" class="tap flex items-center gap-3 rounded-xl bg-white px-4 text-left font-semibold text-danger-700 ring-1 ring-inset ring-cream-300 hover:bg-danger-50 focus-ring"><x-icon name="x" /> Lepas dari ternak</button>
                </div>
            </template>
            <template x-if="actionTag && !actionTag.animal">
                <div class="flex flex-col gap-2">
                    <button type="button" @click="openAssignSheet(actionTag)" class="tap flex items-center gap-3 rounded-xl bg-white px-4 text-left font-semibold text-brand-900 ring-1 ring-inset ring-cream-300 hover:bg-brand-50 focus-ring"><x-icon name="qr" /> Pasang ke ternak</button>
                    <button type="button" @click="remove(actionTag)" class="tap flex items-center gap-3 rounded-xl bg-white px-4 text-left font-semibold text-danger-700 ring-1 ring-inset ring-cream-300 hover:bg-danger-50 focus-ring"><x-icon name="trash" /> Hapus QR (hanya jika belum pernah dipakai)</button>
                </div>
            </template>
        </div>
    </x-bottom-sheet>
</div>
@endsection
