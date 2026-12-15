{{-- Temporary local-only style guide. Wire with a local-only route: Route::view('/dev/styleguide', 'pages.dev.styleguide'). --}}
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

@extends('layouts.public', ['page' => 'dev/styleguide', 'title' => 'Style guide', 'seo' => ['title' => 'Style guide - Dedy Jaya Farm', 'robots' => 'noindex, nofollow'], 'breadcrumbs' => [['label' => 'Beranda', 'url' => url('/')], ['label' => 'Style guide']]])

@section('content')
    <div class="container-page flex flex-col gap-14 py-8">
        <x-layout.page-header eyebrow="Desain" title="Style guide" subtitle="Semua komponen dasar Dedy Jaya Farm di satu halaman.">
            <x-slot:actions>
                <x-ui.button icon="check" @click="$store.toast.success('Bobot berhasil disimpan')">Tes toast</x-ui.button>
            </x-slot:actions>
        </x-layout.page-header>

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
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Tombol</h2>
            <div class="flex flex-wrap gap-3">
                <x-ui.button icon="plus">Tambah ternak</x-ui.button>
                <x-ui.button variant="secondary" icon="printer">Cetak QR</x-ui.button>
                <x-ui.button variant="accent" icon="scale">Catat timbang</x-ui.button>
                <x-ui.button variant="outline">Outline</x-ui.button>
                <x-ui.button variant="ghost" icon="undo">Urungkan</x-ui.button>
                <x-ui.button variant="danger" icon="trash">Hapus</x-ui.button>
                <x-ui.whatsapp-button number="081234567890" message="Halo" />
                <x-ui.button loading>Menyimpan</x-ui.button>
                <div x-data="{ saving: false }"><x-ui.button loading-when="saving" @click="saving = true; setTimeout(() => saving = false, 1500)">Klik untuk memuat</x-ui.button></div>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button size="sm">Kecil</x-ui.button><x-ui.button>Sedang</x-ui.button><x-ui.button size="lg" icon-right="arrow-right">Besar</x-ui.button>
            </div>
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Ikon</h2>
            <div class="grid grid-cols-4 gap-3 sm:grid-cols-8 lg:grid-cols-12">
                @foreach (['home', 'cow', 'goat', 'scale', 'syringe', 'heart-pulse', 'calendar', 'qr', 'printer', 'search', 'plus', 'chevron-right', 'whatsapp', 'user', 'users', 'shield', 'settings', 'logout', 'trash', 'undo', 'check', 'x', 'alert', 'info', 'camera', 'share', 'tag', 'cash', 'clock', 'menu', 'edit', 'image', 'map-pin', 'chart', 'archive', 'leaf', 'install'] as $icon)
                    <div class="flex flex-col items-center gap-1 rounded-xl bg-white p-3 text-xs text-ink-muted shadow-card">
                        <x-ui.icon :name="$icon" class="size-7 text-brand-800" />{{ $icon }}
                    </div>
                @endforeach
            </div>
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Ilustrasi</h2>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                @foreach (['cow', 'goat', 'barn', 'empty-box', 'magnifier', 'broken-fence'] as $art)
                    <x-ui.card padding="sm" class="text-center text-sm"><x-ui.illustration :name="$art" class="mx-auto w-full" />{{ $art }}</x-ui.card>
                @endforeach
            </div>
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Badge</h2>
            <div class="flex flex-wrap gap-2">
                @foreach (['available', 'booked', 'sold', 'archived'] as $status)
                    <x-animal.status-badge :status="$status" />
                @endforeach
                <x-ui.badge tone="accent" icon="star">Siap qurban</x-ui.badge>
                <x-ui.badge tone="danger" dot>Terlambat 2 hari</x-ui.badge>
                <x-ui.badge tone="info" dot>3 hari lagi</x-ui.badge>
                <x-ui.badge tone="solid">Baru</x-ui.badge>
            </div>
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Stat & kartu</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4" x-reveal.stagger>
                <x-ui.stat-tile label="Sapi tersedia" :value="12" icon="cow" hint="3 sudah dipesan" />
                <x-ui.stat-tile label="Kambing tersedia" :value="48" icon="goat" tone="accent" />
                <x-ui.stat-tile label="Pendapatan Desember" :value="125000000" format="rupiahShort" display="Rp 125 jt" icon="cash" tone="success" />
                <x-ui.stat-tile label="Jadwal terlambat" :value="2" icon="alert" tone="danger" href="#" />
            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <x-ui.card>
                    <x-slot:header>Jadwal minggu ini <x-ui.badge tone="warn">4</x-ui.badge></x-slot:header>
                    <p class="text-ink-muted">Isi kartu biasa.</p>
                    <x-slot:footer><x-ui.button variant="ghost" size="sm" icon-right="chevron-right">Lihat semua</x-ui.button></x-slot:footer>
                </x-ui.card>
                <x-ui.alert tone="warn" title="Perhatian">QR yang sudah dicetak akan ikut berubah kalau alamat web diganti.</x-ui.alert>
            </div>
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Kartu ternak (server & Alpine)</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($sampleAnimals as $animal)
                    <x-animal.card :animal="$animal" :priority="$loop->first" />
                @endforeach
                <x-animal.card skeleton />
            </div>
            <div x-data="{ items: @js($sampleAnimals) }" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <template x-for="animal in items" :key="animal.id"><x-animal.card-template /></template>
            </div>
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Skeleton</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3" aria-busy="true">
                <x-ui.skeleton variant="stat" />
                <x-ui.skeleton variant="card" :label="false" />
                <x-ui.skeleton variant="chart" :label="false" />
            </div>
            <div class="rounded-card bg-white shadow-card" aria-busy="true"><x-ui.skeleton variant="table-row" :count="3" /></div>
            <div class="flex flex-col gap-2" aria-busy="true"><x-ui.skeleton variant="list-item" :count="2" /></div>
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Empty state</h2>
            <x-ui.card>
                <x-ui.empty-state title="Belum ada ternak" illustration="barn">
                    Tambahkan sapi atau kambing pertama Anda. Hanya butuh 1 menit.
                    <x-slot:actions><x-ui.button icon="plus">Tambah ternak</x-ui.button></x-slot:actions>
                </x-ui.empty-state>
            </x-ui.card>
        </section>

        <section class="{{ $section }}" id="formulir">
            <h2 class="text-2xl">Formulir</h2>
            <p class="max-w-3xl text-ink-muted">Semua kontrol dibuat khusus (bukan bawaan browser): tinggi minimal 48px, label selalu terlihat, kolom opsional ditandai “boleh kosong”, galat tampil di bawah kolom. Di HP, daftar pilihan dan kalender muncul dari bawah layar.</p>
            <x-ui.card>
                <form class="grid grid-cols-1 gap-6 md:grid-cols-2"
                    x-data="{ form: { price_min: 25000000, weighed_at: null, sort: 'newest', breed_id: null, breed_name: '', coat_color: '', breeds: [], scope: '', bcs: '3', weight: 352.5, labels: 8, birth_date: null, remember: true, permissions: ['dashboard:animals:view'], is_published: true }, q: '', errors: { name: 'Nama wajib diisi.' } }"
                    @submit.prevent>
                    <x-form.input name="name" label="Nama ternak" placeholder="Contoh: Bima" required alpine-error="errors.name" />
                    <x-form.rupiah name="price_min" label="Harga" model="form.price_min" optional />

                    <x-form.select name="sort" label="Urutkan" x-model="form.sort"
                        :options="['newest' => 'Terbaru', 'price_asc' => 'Harga termurah', 'price_desc' => 'Harga termahal', 'weight_desc' => ['label' => 'Paling berat', 'description' => 'Berat timbang terakhir']]" />
                    <x-form.combobox name="breed_id" label="Ras" x-model="form.breed_id" creatable create-name="breed_name" placeholder="Ketik nama ras…"
                        :options="[1 => 'Limosin', 2 => 'Simental', 3 => 'Bali', 4 => 'Madura', 5 => 'Brahman', 6 => 'Peranakan Ongole']"
                        @create="form.breed_name = $event.detail.query" hint="Belum ada di daftar? Ketik lalu pilih “Tambah”." />

                    <x-form.multi-select name="breeds" label="Ras (boleh lebih dari satu)" x-model="form.breeds" searchable select-all optional
                        :options="['limosin' => 'Limosin', 'simental' => 'Simental', 'bali' => 'Bali', 'madura' => 'Madura', 'brahman' => 'Brahman']" />
                    <x-form.combobox name="coat_color" label="Warna bulu" x-model="form.coat_color" free-text optional icon="leaf" placeholder="Contoh: coklat"
                        :options="['Putih', 'Coklat', 'Hitam', 'Belang hitam putih', 'Merah bata']" />

                    <x-form.date name="weighed_at" label="Tanggal timbang" max="today" x-model="form.weighed_at" />
                    <x-form.date name="birth_date" label="Tanggal lahir" max="today" empty optional x-model="form.birth_date" />
                    <x-form.date name="next_due" label="Jadwal berikutnya" min="today" :quick="[7 => '1 minggu lagi', '1m' => '1 bulan lagi', '3m' => '3 bulan lagi']" empty optional />

                    <div class="md:col-span-2">
                        <x-form.number-stepper name="weight_kg" label="Berat sekarang" class="max-w-xl" unit="kg" step="0.5" size="lg" :compare="340" compare-label="dari timbang 3 Des" warn-percent="15" x-model="form.weight" />
                    </div>
                    <x-form.number-stepper name="labels" label="Jumlah label QR" :min="1" :max="50" :decimals="0" unit="label" :chips="[4 => '4', 8 => '8', 12 => '12', 16 => '16']" x-model="form.labels" />

                    <x-form.segmented name="scope" label="Jenis ternak" :options="['' => 'Semua', 'cow' => ['label' => 'Sapi', 'icon' => 'cow'], 'goat' => ['label' => 'Kambing', 'icon' => 'goat']]" x-model="form.scope" />
                    <div class="md:col-span-2">
                        <x-form.segmented name="bcs" label="Kondisi badan" :columns="5" size="lg" x-model="form.bcs"
                            :options="['1' => ['label' => '1', 'description' => 'Kurus'], '2' => ['label' => '2', 'description' => 'Agak kurus'], '3' => ['label' => '3', 'description' => 'Sedang'], '4' => ['label' => '4', 'description' => 'Gemuk'], '5' => ['label' => '5', 'description' => 'Sangat gemuk']]" />
                    </div>

                    <x-form.search label="Cari ternak" placeholder="Nomor, nama, atau ras" x-model="q" show-label hint="Tekan Esc untuk menghapus." />
                    <x-form.password name="password" label="Kata sandi" />

                    <div class="flex flex-col gap-2">
                        <x-form.checkbox name="remember" label="Ingat saya di HP ini" x-model="form.remember" />
                        <x-form.checkbox name="permissions[]" value="dashboard:animals:view" label="Lihat ternak" description="Daftar dan detail ternak" card x-model="form.permissions" />
                        <x-form.checkbox name="permissions[]" value="animals.edit" label="Ubah ternak" description="Tambah, ubah, hapus ternak" card x-model="form.permissions" />
                    </div>
                    <div class="flex flex-col gap-3">
                        <x-form.toggle name="is_published" label="Tampilkan di website" description="Pembeli bisa melihat ternak ini." x-model="form.is_published" />
                        <x-form.textarea name="note" label="Catatan" optional rows="3" />
                    </div>

                    <div class="md:col-span-2">
                        <x-form.radio-cards name="species" label="Jenis ternak" :options="['cow' => ['label' => 'Sapi', 'description' => 'Maks. 2.000 kg', 'icon' => 'cow'], 'goat' => ['label' => 'Kambing', 'description' => 'Maks. 500 kg', 'icon' => 'goat']]" value="cow" required />
                    </div>
                    <div class="md:col-span-2">
                        <x-form.file name="photos[]" label="Foto ternak" multiple optional hint="Bisa pilih beberapa foto sekaligus." />
                    </div>
                    <div class="md:col-span-2">
                        <x-ui.sticky-actions>
                            <x-ui.button variant="ghost">Batal</x-ui.button>
                            <x-ui.button type="submit" icon="check">Simpan</x-ui.button>
                        </x-ui.sticky-actions>
                    </div>
                </form>
            </x-ui.card>
            <x-ui.scroll-row label="Contoh baris chip" class="gap-2">
                @foreach (['Semua', 'Tersedia', 'Dibooking', 'Terjual', 'Belum ditimbang 30 hari', 'Ada jadwal terlambat', 'Belum punya QR', 'Belum ada foto'] as $chip)
                    <button type="button" class="min-h-11 rounded-full bg-white px-4 font-semibold whitespace-nowrap text-brand-800 ring-1 ring-cream-300 aria-pressed:bg-brand-800 aria-pressed:text-white" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $chip }}</button>
                @endforeach
            </x-ui.scroll-row>
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Tabs, modal, bottom sheet, konfirmasi</h2>
            <x-ui.tabs id="contoh" :hash="false" :tabs="['ringkasan' => ['label' => 'Ringkasan', 'icon' => 'info'], 'timbang' => ['label' => 'Timbang', 'icon' => 'scale', 'count' => 5], 'kesehatan' => ['label' => 'Kesehatan', 'icon' => 'syringe']]">
                <x-ui.tab-panel name="ringkasan"><x-ui.card>Ringkasan ternak.</x-ui.card></x-ui.tab-panel>
                <x-ui.tab-panel name="timbang" lazy>
                    <x-ui.card>
                        <div x-data="styleguideChart" class="relative h-64">
                            <x-ui.skeleton variant="chart" class="absolute inset-0" x-show="loading" />
                            <canvas x-ref="canvas" aria-label="Grafik bobot" role="img"></canvas>
                        </div>
                    </x-ui.card>
                </x-ui.tab-panel>
                <x-ui.tab-panel name="kesehatan"><x-ui.card>Riwayat kesehatan.</x-ui.card></x-ui.tab-panel>
            </x-ui.tabs>
            <div class="flex flex-wrap gap-3">
                <x-ui.button variant="secondary" @click="$dispatch('open-modal', 'contoh-modal')">Buka modal</x-ui.button>
                <x-ui.button variant="secondary" @click="$dispatch('open-modal', 'contoh-sheet')">Buka bottom sheet</x-ui.button>
                <x-ui.button variant="danger" x-data @click="if (await $store.confirm.ask({ title: 'Jual Sapi Bima?', message: 'Status berubah menjadi Terjual.', confirmText: 'Ya, catat penjualan', tone: 'danger', details: [{ label: 'Pembeli', value: 'Pak Budi' }, { label: 'Harga', value: $fmt.rupiah(25000000) }] })) $store.toast.success('Penjualan dicatat')">Konfirmasi</x-ui.button>
                <x-ui.button variant="ghost" icon="undo" @click="$store.toast.push({ message: 'Catatan timbang dihapus', action: { label: 'Urungkan', handler: () => $store.toast.info('Dikembalikan') } })">Toast + urungkan</x-ui.button>
                <div x-data="shareButton({ title: 'Sapi Bima', url: 'https://contoh.test/sapi/bima' })"><x-ui.button variant="secondary" icon="share" @click="share()">Bagikan</x-ui.button></div>
                <div x-data="copyButton({ text: 'Q001', message: 'Kode QR disalin' })"><x-ui.button variant="secondary" icon="check" @click="copy()"><span x-text="copied ? 'Tersalin' : 'Salin kode'">Salin kode</span></x-ui.button></div>
            </div>
            <x-ui.modal name="contoh-modal" title="Catat timbang" description="Sapi Bima · SP-012" :sheet="false">
                <x-form.input name="modal_weight" label="Bobot" suffix="kg" type="number" />
                <x-slot:footer>
                    <x-ui.button variant="secondary" @click="close()">Batal</x-ui.button>
                    <x-ui.button @click="close(); $store.toast.success('Tersimpan')">Simpan</x-ui.button>
                </x-slot:footer>
            </x-ui.modal>
            <x-ui.bottom-sheet name="contoh-sheet" title="Mau mencatat apa?">
                <p class="pb-4 text-ink-muted">Isi bottom sheet.</p>
            </x-ui.bottom-sheet>
        </section>

        <section class="{{ $section }}">
            <h2 class="text-2xl">Format (JS)</h2>
            <x-ui.card>
                <ul class="nums flex flex-col gap-1" x-data>
                    <li x-text="$fmt.rupiah(25000000) + ' — ' + $fmt.terbilangRupiah(25000000)"></li>
                    <li x-text="$fmt.terbilang(1234567891011)"></li>
                    <li x-text="$fmt.formatDate('2026-12-05') + ' · ' + $fmt.relativeDays($fmt.todayIso(3)) + ' · ' + $fmt.relativeDays($fmt.todayIso(-2))"></li>
                    <li x-text="$fmt.kg(412.5) + ' · ' + $fmt.age('2024-09-01') + ' · ' + $fmt.rupiahShort(1500000000)"></li>
                </ul>
            </x-ui.card>
        </section>
    </div>
@endsection
