{{--
    Public home page. Data: $home (settings), $featured (card arrays), $stats (array|null), $whatsappUrl, $seo.
--}}
@extends('layouts.public', ['page' => 'public/home', 'seo' => $seo, 'mainClass' => 'pb-20 sm:pb-0'])

@section('content')
    @php
        $farmName = $home['farm_name'];
        $steps = [
            ['icon' => 'search', 'title' => 'Pilih ternak', 'text' => 'Lihat foto, berat, umur, dan harga di katalog. Semua data diperbarui dari kandang.'],
            ['icon' => 'whatsapp', 'title' => 'Tanya lewat WhatsApp', 'text' => 'Tekan tombol WhatsApp di halaman ternak. Pesan sudah terisi otomatis, tinggal kirim.'],
            ['icon' => 'map-pin', 'title' => 'Lihat langsung', 'text' => 'Silakan datang ke kandang. Pindai QR di kandang untuk melihat riwayat ternaknya.'],
            ['icon' => 'check-circle', 'title' => 'Booking & bayar', 'text' => 'Ternak bisa dipesan dulu dengan uang muka. Pelunasan dan pengantaran diatur bersama.'],
        ];
    @endphp

    @if ($home['home_show_hero'])
        {{-- No overflow-hidden on the section: the search suggestion panel must hang over the next section. --}}
        <section class="relative z-20 bg-brand-900 text-white" aria-labelledby="judul-beranda">
            <div class="pointer-events-none absolute inset-0 overflow-hidden bg-[radial-gradient(ellipse_at_top_right,rgb(231_165_74/0.28),transparent_55%),radial-gradient(ellipse_at_bottom_left,rgb(95_154_119/0.35),transparent_50%)]" aria-hidden="true"></div>
            <div class="container-page relative grid grid-cols-1 items-center gap-10 py-12 sm:py-16 lg:grid-cols-[1.15fr_0.85fr] lg:py-20">
                <div class="flex flex-col gap-5 motion-safe:animate-fade-up">
                    @if ($home['hero_eyebrow'])
                        <p class="inline-flex w-fit items-center gap-2 rounded-full bg-white/10 px-4 py-1.5 text-sm font-semibold text-accent-200 ring-1 ring-white/15">
                            <x-ui.icon name="leaf" class="size-4" />{{ $home['hero_eyebrow'] }}
                        </p>
                    @endif
                    <h1 id="judul-beranda" class="text-4xl leading-tight font-extrabold text-balance sm:text-5xl">{{ $home['hero_title'] }}</h1>
                    @if ($home['hero_description'])
                        <p class="max-w-xl text-lg text-white/85 sm:text-xl">{{ $home['hero_description'] }}</p>
                    @endif

                    <x-search.box id="hero-search" tone="dark" species-routing placeholder="Contoh: sapi limosin 25 juta" class="mt-2 max-w-xl" />

                    <div class="flex flex-wrap gap-2" aria-label="Pintasan katalog">
                        <a href="{{ url('/sapi') }}" class="focus-ring tap inline-flex items-center gap-2 rounded-full bg-white/10 px-4 font-semibold ring-1 ring-white/20 transition hover:bg-white/20">
                            <x-ui.icon name="cow" class="size-5" />Sapi
                        </a>
                        <a href="{{ url('/kambing') }}" class="focus-ring tap inline-flex items-center gap-2 rounded-full bg-white/10 px-4 font-semibold ring-1 ring-white/20 transition hover:bg-white/20">
                            <x-ui.icon name="goat" class="size-5" />Kambing
                        </a>
                        <a href="{{ url('/sapi?qurban=1') }}" class="focus-ring tap inline-flex items-center gap-2 rounded-full bg-white/10 px-4 font-semibold ring-1 ring-white/20 transition hover:bg-white/20">
                            <x-ui.icon name="star" class="size-5" />Sapi qurban
                        </a>
                        <a href="{{ url('/kambing?qurban=1') }}" class="focus-ring tap inline-flex items-center gap-2 rounded-full bg-white/10 px-4 font-semibold ring-1 ring-white/20 transition hover:bg-white/20">
                            <x-ui.icon name="star" class="size-5" />Kambing qurban
                        </a>
                    </div>
                </div>

                <div class="relative hidden overflow-clip lg:block [overflow-clip-margin:2rem]" aria-hidden="true">
                    <div class="absolute inset-6 rounded-[3rem] bg-cream-100/10 blur-2xl"></div>
                    <div class="relative grid grid-cols-2 gap-4">
                        <div class="rounded-sheet bg-cream-100 p-6 shadow-lift motion-safe:animate-fade-up [animation-delay:120ms]"><x-ui.illustration name="cow" class="w-full" /></div>
                        <div class="mt-12 rounded-sheet bg-accent-100 p-6 shadow-lift motion-safe:animate-fade-up [animation-delay:240ms]"><x-ui.illustration name="goat" class="w-full" /></div>
                    </div>
                </div>
            </div>
        </section>
    @else
        <h1 class="sr-only">{{ $farmName }}</h1>
    @endif

    @if ($home['home_show_featured'])
        <section class="container-page pt-14 sm:pt-20" aria-labelledby="judul-pilihan">
            <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-sm font-bold tracking-wide text-accent-700 uppercase">Siap dibawa pulang</p>
                    <h2 id="judul-pilihan" class="text-2xl font-extrabold text-brand-900 sm:text-3xl">Ternak pilihan</h2>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button href="{{ url('/sapi') }}" variant="outline" icon="cow">Semua sapi</x-ui.button>
                    <x-ui.button href="{{ url('/kambing') }}" variant="outline" icon="goat">Semua kambing</x-ui.button>
                </div>
            </div>

            @if (count($featured))
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3" x-reveal.stagger>
                    @foreach ($featured as $card)
                        <x-animal.card :animal="$card" :priority="$loop->first && ! $home['home_show_hero']" />
                    @endforeach
                </div>
            @else
                <x-ui.card>
                    <x-ui.empty-state title="Belum ada ternak yang tersedia" illustration="barn">
                        Ternak baru sedang kami siapkan. Tanyakan stok terbaru lewat WhatsApp, kami bantu carikan.
                        @if ($whatsappUrl)
                            <x-slot:actions>
                                <x-ui.button variant="whatsapp" icon="whatsapp" :href="$whatsappUrl" target="_blank" rel="noopener">Tanya stok via WhatsApp</x-ui.button>
                            </x-slot:actions>
                        @endif
                    </x-ui.empty-state>
                </x-ui.card>
            @endif
        </section>
    @endif

    @if ($stats !== null)
        <section aria-label="Data peternakan" class="container-page pt-14 sm:pt-20">
            <div class="mb-6 max-w-2xl">
                <p class="text-sm font-bold tracking-wide text-accent-700 uppercase">Bisa Anda cek sendiri</p>
                <h2 class="text-2xl font-extrabold text-brand-900 sm:text-3xl">Ditimbang rutin, vaksin tercatat, ada QR di kandang</h2>
            </div>
            <dl class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4" x-reveal.stagger>
                @foreach ([
                    ['key' => 'available', 'label' => 'Ternak siap dibeli', 'icon' => 'check-circle', 'hint' => $stats['cows'].' sapi · '.$stats['goats'].' kambing'],
                    ['key' => 'weight_records', 'label' => 'Catatan timbang', 'icon' => 'scale', 'hint' => 'Berat dicatat rutin'],
                    ['key' => 'health_records', 'label' => 'Catatan kesehatan', 'icon' => 'heart-pulse', 'hint' => 'Vaksin, obat, perawatan'],
                    ['key' => 'sold', 'label' => 'Sudah sampai ke pembeli', 'icon' => 'tag', 'hint' => 'Lihat galeri terjual'],
                ] as $tile)
                    <div class="surface flex flex-col gap-1 p-4 sm:p-5" data-stat="{{ $tile['key'] }}" data-value="{{ $stats[$tile['key']] }}">
                        <dt class="flex items-center gap-2 text-sm font-semibold text-ink-muted">
                            <x-ui.icon :name="$tile['icon']" class="size-5 text-brand-600" />{{ $tile['label'] }}
                        </dt>
                        <dd class="nums text-3xl font-extrabold text-brand-900 sm:text-4xl"
                            x-data="countUp({ to: {{ (int) $stats[$tile['key']] }} })" x-intersect.once="start()" x-text="started ? text : @js(number_format($stats[$tile['key']], 0, ',', '.'))">{{ number_format($stats[$tile['key']], 0, ',', '.') }}</dd>
                        <dd class="text-sm text-ink-muted">{{ $tile['hint'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    <section id="cara-membeli" class="container-page scroll-mt-24 pt-14 sm:pt-20" aria-labelledby="judul-cara">
        <div class="mb-6 max-w-2xl">
            <p class="text-sm font-bold tracking-wide text-accent-700 uppercase">Mudah dan jelas</p>
            <h2 id="judul-cara" class="text-2xl font-extrabold text-brand-900 sm:text-3xl">Cara membeli</h2>
        </div>
        <ol class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4" x-reveal.stagger>
            @foreach ($steps as $step)
                <li class="surface relative flex flex-col gap-3 p-5">
                    <span class="flex items-center gap-3">
                        <span class="grid size-11 place-items-center rounded-full bg-brand-800 text-lg font-extrabold text-white" aria-hidden="true">{{ $loop->iteration }}</span>
                        <x-ui.icon :name="$step['icon']" class="size-6 text-accent-600" />
                    </span>
                    <h3 class="text-lg font-bold text-brand-900"><span class="sr-only">Langkah {{ $loop->iteration }}: </span>{{ $step['title'] }}</h3>
                    <p class="text-ink-muted">{{ $step['text'] }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    @if ($home['home_show_care_story'])
        <section id="cerita-perawatan" class="container-page scroll-mt-24 pt-14 sm:pt-20" aria-labelledby="judul-perawatan">
            <div class="grid grid-cols-1 gap-8 overflow-hidden rounded-sheet bg-cream-200/70 p-6 sm:p-10 lg:grid-cols-2 lg:items-center" x-reveal>
                <div class="flex flex-col gap-4">
                    <p class="text-sm font-bold tracking-wide text-accent-700 uppercase">Cara kami merawat</p>
                    <h2 id="judul-perawatan" class="text-2xl font-extrabold text-brand-900 sm:text-3xl">{{ $home['about_title'] ?: 'Dirawat setiap hari, dicatat dengan jujur' }}</h2>
                    <p class="text-lg text-ink-muted">{{ $home['about_description'] ?: 'Setiap sapi dan kambing kami beri pakan hijauan segar, kandang yang bersih, dan pemeriksaan rutin. Semua kegiatan itu kami catat, jadi Anda bisa melihat sendiri perkembangan ternak sebelum membeli.' }}</p>
                    <ul class="flex flex-col gap-3">
                        @foreach ([
                            ['scale', 'Ditimbang rutin, perkembangan berat bisa dilihat dalam grafik.'],
                            ['syringe', 'Vaksin dan obat cacing terjadwal, riwayatnya terbuka.'],
                            ['leaf', 'Pakan hijauan segar dan konsentrat setiap hari.'],
                        ] as [$icon, $text])
                            <li class="flex items-start gap-3">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white text-brand-700 shadow-card"><x-ui.icon :name="$icon" class="size-5" /></span>
                                <span class="pt-2 text-ink">{{ $text }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="surface flex flex-col gap-4 p-6" aria-labelledby="judul-qr">
                    <div class="flex items-center gap-3">
                        <span class="grid size-12 place-items-center rounded-2xl bg-brand-800 text-white"><x-ui.icon name="qr" class="size-7" /></span>
                        <h3 id="judul-qr" class="text-xl font-bold text-brand-900">Ada QR di setiap kandang</h3>
                    </div>
                    <p class="text-ink-muted">Saat berkunjung, arahkan kamera HP ke kode QR yang tergantung di kandang. Halaman ternak itu langsung terbuka: foto, berat, umur, dan riwayat kesehatannya.</p>
                    <ol class="flex flex-col gap-2 text-ink">
                        <li class="flex gap-2"><span class="font-bold text-accent-700">1.</span> Buka kamera HP.</li>
                        <li class="flex gap-2"><span class="font-bold text-accent-700">2.</span> Arahkan ke kode QR di kandang.</li>
                        <li class="flex gap-2"><span class="font-bold text-accent-700">3.</span> Tekan tautan yang muncul.</li>
                    </ol>
                </div>
            </div>
        </section>
    @endif

    @if ($home['home_show_contact'])
        <section id="hubungi" class="container-page scroll-mt-24 pt-14 sm:pt-20" aria-labelledby="judul-kontak">
            <div class="grid grid-cols-1 gap-6 rounded-sheet bg-brand-800 p-6 text-white sm:p-10 lg:grid-cols-[1.2fr_1fr] lg:items-center" x-reveal>
                <div class="flex flex-col gap-3">
                    <h2 id="judul-kontak" class="text-2xl font-extrabold sm:text-3xl">Mau lihat langsung atau tanya harga?</h2>
                    <p class="text-lg text-white/85">Kirim pesan WhatsApp, kami balas secepatnya. Anda juga boleh datang ke kandang.</p>
                    <dl class="mt-2 flex flex-col gap-3 text-white/90">
                        @if ($home['address'])
                            <div class="flex gap-3"><dt><x-ui.icon name="map-pin" class="size-6 text-accent-300" /><span class="sr-only">Alamat</span></dt><dd>{{ $home['address'] }}</dd></div>
                        @endif
                        @if ($home['opening_hours'])
                            <div class="flex gap-3"><dt><x-ui.icon name="clock" class="size-6 text-accent-300" /><span class="sr-only">Jam kunjung</span></dt><dd>{{ $home['opening_hours'] }}</dd></div>
                        @endif
                    </dl>
                </div>
                <div class="flex flex-col gap-3">
                    @if ($whatsappUrl)
                        <x-ui.button variant="whatsapp" size="lg" icon="whatsapp" block :href="$whatsappUrl" target="_blank" rel="noopener">Chat WhatsApp sekarang</x-ui.button>
                    @endif
                    @if ($home['google_maps_url'])
                        <x-ui.button variant="secondary" size="lg" icon="map-pin" block :href="$home['google_maps_url']" target="_blank" rel="noopener">Buka petunjuk jalan</x-ui.button>
                    @endif
                    <x-ui.button variant="ghost" size="lg" icon="map-pin" block href="{{ url('/kontak') }}" class="text-white hover:bg-white/10">Alamat, jam kunjung &amp; cara berkunjung</x-ui.button>
                </div>
            </div>
        </section>
    @endif
@endsection
