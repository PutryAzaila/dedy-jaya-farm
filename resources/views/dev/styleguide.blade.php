{{-- Temporary local-only style guide. Wire with a local-only route: Route::view('/dev/styleguide', 'dev.styleguide'). --}}
@php
    $sampleAnimals = [
        ['id' => 1, 'name' => 'Sapi Bima', 'tag_number' => 'SP-012', 'url' => '#', 'species' => 'cow', 'species_label' => 'Sapi', 'breed' => 'Limosin', 'gender_label' => 'Jantan', 'photo' => null, 'weight_kg' => 412.5, 'age_label' => '2 thn 3 bln', 'price_min' => 25000000, 'price_max' => 27000000, 'status' => 'available', 'is_qurban_eligible' => true],
        ['id' => 2, 'name' => 'Kambing Ceria', 'tag_number' => 'KB-004', 'url' => '#', 'species' => 'goat', 'species_label' => 'Kambing', 'breed' => 'Etawa', 'gender_label' => 'Betina', 'photo' => null, 'weight_kg' => 38, 'age_label' => '1 thn 2 bln', 'price_min' => 4500000, 'price_max' => null, 'status' => 'booked', 'is_qurban_eligible' => true],
        ['id' => 3, 'name' => 'Sapi Mawar', 'tag_number' => 'SP-020', 'url' => '#', 'species' => 'cow', 'species_label' => 'Sapi', 'breed' => 'Bali', 'gender_label' => 'Betina', 'photo' => null, 'weight_kg' => 290, 'age_label' => '1 thn 6 bln', 'price_label' => 'Rp 18.000.000', 'status' => 'sold', 'is_qurban_eligible' => false],
    ];
    $section = 'flex flex-col gap-5 scroll-mt-24';
    $swatches = [
        'brand' => [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950],
        'accent' => [50, 100, 200, 300, 400, 500, 600, 700, 800, 900],
        'cream' => [50, 100, 200, 300, 400],
    ];
@endphp

@extends('layouts.public', ['page' => 'styleguide', 'title' => 'Style guide', 'seo' => ['title' => 'Style guide - Dedy Jaya Farm', 'robots' => 'noindex, nofollow'], 'breadcrumbs' => [['label' => 'Beranda', 'url' => url('/')], ['label' => 'Style guide']]])

@section('content')
    <div class="container-page flex flex-col gap-14 py-8">
        <x-page-header eyebrow="Desain" title="Style guide" subtitle="Semua komponen dasar Dedy Jaya Farm di satu halaman.">
            <x-slot:actions>
                <x-button variant="secondary" icon="text-size" @click="$store.textSize.increase()">Perbesar tulisan</x-button>
                <x-button icon="check" @click="$store.toast.success('Bobot berhasil disimpan')">Tes toast</x-button>
            </x-slot:actions>
        </x-page-header>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Warna</h2>
            @foreach ($swatches as $name => $shades)
                <div class="flex flex-wrap gap-2">
                    @foreach ($shades as $shade)
                        <div class="flex w-20 flex-col gap-1 text-xs">
                            <span class="h-12 rounded-xl ring-1 ring-black/5 bg-{{ $name }}-{{ $shade }}"></span>{{ $name }}-{{ $shade }}
                        </div>
                    @endforeach
                </div>
            @endforeach
            {{-- safelist for dynamic swatches --}}
            <span class="hidden bg-brand-50 bg-brand-100 bg-brand-200 bg-brand-300 bg-brand-400 bg-brand-500 bg-brand-600 bg-brand-700 bg-brand-800 bg-brand-900 bg-brand-950 bg-accent-50 bg-accent-100 bg-accent-200 bg-accent-300 bg-accent-400 bg-accent-500 bg-accent-600 bg-accent-700 bg-accent-800 bg-accent-900 bg-cream-50 bg-cream-100 bg-cream-200 bg-cream-300 bg-cream-400"></span>
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Tipografi</h2>
            <p class="text-5xl font-extrabold text-brand-900">Sapi sehat, riwayat jelas</p>
            <p class="text-3xl font-bold text-brand-900">Judul halaman</p>
            <p class="text-xl font-semibold">Subjudul kartu</p>
            <p>Teks biasa 17px untuk mudah dibaca. <span class="text-ink-muted">Teks pendukung.</span> <span class="nums font-mono">Q001</span></p>
            <x-text-size-toggle />
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Tombol</h2>
            <div class="flex flex-wrap gap-3">
                <x-button icon="plus">Tambah ternak</x-button>
                <x-button variant="secondary" icon="printer">Cetak QR</x-button>
                <x-button variant="accent" icon="scale">Catat timbang</x-button>
                <x-button variant="outline">Outline</x-button>
                <x-button variant="ghost" icon="undo">Urungkan</x-button>
                <x-button variant="danger" icon="trash">Hapus</x-button>
                <x-whatsapp-button number="081234567890" message="Halo" />
                <x-button loading>Menyimpan</x-button>
                <div x-data="{ saving: false }"><x-button loading-when="saving" @click="saving = true; setTimeout(() => saving = false, 1500)">Klik untuk memuat</x-button></div>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <x-button size="sm">Kecil</x-button><x-button>Sedang</x-button><x-button size="lg" icon-right="arrow-right">Besar</x-button>
            </div>
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Ikon</h2>
            <div class="grid grid-cols-4 gap-3 sm:grid-cols-8 lg:grid-cols-12">
                @foreach (['home', 'cow', 'goat', 'scale', 'syringe', 'heart-pulse', 'calendar', 'qr', 'printer', 'search', 'plus', 'chevron-right', 'whatsapp', 'user', 'users', 'shield', 'settings', 'logout', 'trash', 'undo', 'check', 'x', 'alert', 'info', 'camera', 'share', 'tag', 'cash', 'clock', 'menu', 'text-size', 'edit', 'image', 'map-pin', 'chart', 'archive', 'leaf', 'install'] as $icon)
                    <div class="flex flex-col items-center gap-1 rounded-xl bg-white p-3 text-xs text-ink-muted shadow-card">
                        <x-icon :name="$icon" class="size-7 text-brand-800" />{{ $icon }}
                    </div>
                @endforeach
            </div>
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Ilustrasi</h2>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                @foreach (['cow', 'goat', 'barn', 'empty-box', 'magnifier', 'broken-fence'] as $art)
                    <x-card padding="sm" class="text-center text-sm"><x-illustration :name="$art" class="mx-auto w-full" />{{ $art }}</x-card>
                @endforeach
            </div>
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Badge</h2>
            <div class="flex flex-wrap gap-2">
                @foreach (['available', 'booked', 'sold', 'archived'] as $status)
                    <x-status-badge :status="$status" />
                @endforeach
                <x-badge tone="accent" icon="star">Siap qurban</x-badge>
                <x-badge tone="danger" dot>Terlambat 2 hari</x-badge>
                <x-badge tone="info" dot>3 hari lagi</x-badge>
                <x-badge tone="solid">Baru</x-badge>
            </div>
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Stat & kartu</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4" x-reveal.stagger>
                <x-stat-tile label="Sapi tersedia" :value="12" icon="cow" hint="3 sudah dipesan" />
                <x-stat-tile label="Kambing tersedia" :value="48" icon="goat" tone="accent" />
                <x-stat-tile label="Pendapatan Desember" :value="125000000" format="rupiahShort" display="Rp 125 jt" icon="cash" tone="success" />
                <x-stat-tile label="Jadwal terlambat" :value="2" icon="alert" tone="danger" href="#" />
            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <x-card>
                    <x-slot:header>Jadwal minggu ini <x-badge tone="warn">4</x-badge></x-slot:header>
                    <p class="text-ink-muted">Isi kartu biasa.</p>
                    <x-slot:footer><x-button variant="ghost" size="sm" icon-right="chevron-right">Lihat semua</x-button></x-slot:footer>
                </x-card>
                <x-alert tone="warn" title="Perhatian">QR yang sudah dicetak akan ikut berubah kalau alamat web diganti.</x-alert>
            </div>
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Kartu ternak (server & Alpine)</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($sampleAnimals as $animal)
                    <x-animal-card :animal="$animal" :priority="$loop->first" />
                @endforeach
                <x-animal-card skeleton />
            </div>
            <div x-data="{ items: @js($sampleAnimals) }" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <template x-for="animal in items" :key="animal.id"><x-animal-card-template /></template>
            </div>
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Skeleton</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3" aria-busy="true">
                <x-skeleton variant="stat" />
                <x-skeleton variant="card" :label="false" />
                <x-skeleton variant="chart" :label="false" />
            </div>
            <div class="rounded-card bg-white shadow-card" aria-busy="true"><x-skeleton variant="table-row" :count="3" /></div>
            <div class="flex flex-col gap-2" aria-busy="true"><x-skeleton variant="list-item" :count="2" /></div>
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Empty state</h2>
            <x-card>
                <x-empty-state title="Belum ada ternak" illustration="barn">
                    Tambahkan sapi atau kambing pertama Anda. Hanya butuh 1 menit.
                    <x-slot:actions><x-button icon="plus">Tambah ternak</x-button></x-slot:actions>
                </x-empty-state>
            </x-card>
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Formulir</h2>
            <x-card>
                <form class="grid grid-cols-1 gap-5 md:grid-cols-2" x-data="{ form: { price_min: 25000000, weighed_at: null, species: 'cow' }, errors: { name: 'Nama wajib diisi.' } }" @submit.prevent>
                    <x-form.input name="name" label="Nama ternak" placeholder="Contoh: Bima" required alpine-error="errors.name" />
                    <x-form.input name="weight_kg" label="Bobot" type="number" step="0.1" inputmode="decimal" suffix="kg" icon="scale" hint="Gunakan titik atau koma untuk desimal." />
                    <x-form.rupiah name="price_min" label="Harga" model="form.price_min" />
                    <x-form.date name="weighed_at" label="Tanggal timbang" max="today" model="form.weighed_at" />
                    <x-form.select name="breed_id" label="Ras" :options="[1 => 'Limosin', 2 => 'Simental', 3 => 'Bali']" placeholder="Pilih ras" optional />
                    <x-form.password name="password" label="Kata sandi" />
                    <div class="md:col-span-2">
                        <x-form.radio-cards name="species" label="Jenis ternak" x-model="form.species" :options="['cow' => ['label' => 'Sapi', 'description' => 'Maks. 2.000 kg', 'icon' => 'cow'], 'goat' => ['label' => 'Kambing', 'description' => 'Maks. 500 kg', 'icon' => 'goat']]" required />
                    </div>
                    <x-form.textarea name="note" label="Catatan" optional />
                    <x-form.toggle name="is_published" label="Tampilkan di website" description="Pembeli bisa melihat ternak ini." :checked="true" />
                </form>
            </x-card>
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Tabs, modal, bottom sheet, konfirmasi</h2>
            <x-tabs id="contoh" :hash="false" :tabs="['ringkasan' => ['label' => 'Ringkasan', 'icon' => 'info'], 'timbang' => ['label' => 'Timbang', 'icon' => 'scale', 'count' => 5], 'kesehatan' => ['label' => 'Kesehatan', 'icon' => 'syringe']]">
                <x-tab-panel name="ringkasan"><x-card>Ringkasan ternak.</x-card></x-tab-panel>
                <x-tab-panel name="timbang" lazy>
                    <x-card>
                        <div x-data="styleguideChart" class="relative h-64">
                            <x-skeleton variant="chart" class="absolute inset-0" x-show="loading" />
                            <canvas x-ref="canvas" aria-label="Grafik bobot" role="img"></canvas>
                        </div>
                    </x-card>
                </x-tab-panel>
                <x-tab-panel name="kesehatan"><x-card>Riwayat kesehatan.</x-card></x-tab-panel>
            </x-tabs>
            <div class="flex flex-wrap gap-3">
                <x-button variant="secondary" @click="$dispatch('open-modal', 'contoh-modal')">Buka modal</x-button>
                <x-button variant="secondary" @click="$dispatch('open-modal', 'contoh-sheet')">Buka bottom sheet</x-button>
                <x-button variant="danger" x-data @click="if (await $store.confirm.ask({ title: 'Jual Sapi Bima?', message: 'Status berubah menjadi Terjual.', confirmText: 'Ya, catat penjualan', tone: 'danger', details: [{ label: 'Pembeli', value: 'Pak Budi' }, { label: 'Harga', value: $fmt.rupiah(25000000) }] })) $store.toast.success('Penjualan dicatat')">Konfirmasi</x-button>
                <x-button variant="ghost" icon="undo" @click="$store.toast.push({ message: 'Catatan timbang dihapus', action: { label: 'Urungkan', handler: () => $store.toast.info('Dikembalikan') } })">Toast + urungkan</x-button>
                <div x-data="shareButton({ title: 'Sapi Bima', url: 'https://contoh.test/sapi/bima' })"><x-button variant="secondary" icon="share" @click="share()">Bagikan</x-button></div>
                <div x-data="copyButton({ text: 'Q001', message: 'Kode QR disalin' })"><x-button variant="secondary" icon="check" @click="copy()"><span x-text="copied ? 'Tersalin' : 'Salin kode'">Salin kode</span></x-button></div>
            </div>
            <x-modal name="contoh-modal" title="Catat timbang" description="Sapi Bima · SP-012" :sheet="false">
                <x-form.input name="modal_weight" label="Bobot" suffix="kg" type="number" />
                <x-slot:footer>
                    <x-button variant="secondary" @click="close()">Batal</x-button>
                    <x-button @click="close(); $store.toast.success('Tersimpan')">Simpan</x-button>
                </x-slot:footer>
            </x-modal>
            <x-bottom-sheet name="contoh-sheet" title="Mau mencatat apa?">
                <p class="pb-4 text-ink-muted">Isi bottom sheet.</p>
            </x-bottom-sheet>
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Format (JS)</h2>
            <x-card>
                <ul class="nums flex flex-col gap-1" x-data>
                    <li x-text="$fmt.rupiah(25000000) + ' — ' + $fmt.terbilangRupiah(25000000)"></li>
                    <li x-text="$fmt.terbilang(1234567891011)"></li>
                    <li x-text="$fmt.formatDate('2026-12-05') + ' · ' + $fmt.relativeDays($fmt.todayIso(3)) + ' · ' + $fmt.relativeDays($fmt.todayIso(-2))"></li>
                    <li x-text="$fmt.kg(412.5) + ' · ' + $fmt.age('2024-09-01') + ' · ' + $fmt.rupiahShort(1500000000)"></li>
                </ul>
            </x-card>
        </section>
    </div>
@endsection
