{{--
    Public animal profile (/sapi/{slug}, /kambing/{slug}).
    Data: $farm (settings), $soldCount, $animal (Animal), $profile (PublicAnimalResource array), $weights (Collection<WeightRecord>, oldest first),
          $health (PublicHealthRecordResource arrays), $similar (card arrays), $viaQr, $farmName, $whatsappMessage, $seo.
--}}
@php
    $name = $profile['display_name'];
    $speciesLabel = $profile['species']['label'];
    $status = $profile['status']['value'];
    $summary = $profile['weight_summary'];
    $photos = $profile['photos'];
    $upcoming = array_values(array_filter($health, fn ($record) => $record['is_upcoming']));
    $history = array_values(array_filter($health, fn ($record) => ! $record['is_upcoming']));
    $kg = fn ($value) => $value === null ? '–' : rtrim(rtrim(number_format((float) $value, 1, ',', '.'), '0'), ',').' kg';
    $date = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->locale('id')->translatedFormat('j F Y') : null;
    $breadcrumbs = [
        ['label' => 'Beranda', 'url' => url('/')],
        ['label' => $speciesLabel, 'url' => url('/'.$animal->species->urlPrefix())],
        ['label' => $name],
    ];
    $latestVaccine = collect($history)->where('category.value', 'vaccination')->max('performed_at');
    $lastUpdated = collect([$summary['latest_at'], collect($history)->max('performed_at')])->filter()->max();
    $relative = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->locale('id')->diffForHumans() : null;
    $keyFacts = [
        ['icon' => 'scale', 'label' => 'Berat', 'value' => $profile['current_weight_kg'] !== null ? $kg($profile['current_weight_kg']) : 'Belum ditimbang', 'hint' => $summary['latest_at'] ? 'ditimbang '.$relative($summary['latest_at']) : null],
        ['icon' => 'calendar', 'label' => 'Umur', 'value' => $profile['age_label'] ? $profile['age_label'] : 'Belum diketahui', 'hint' => $profile['age_label'] && $profile['birth_date_is_estimate'] ? 'perkiraan' : null],
        ['icon' => 'star', 'label' => 'Siap qurban', 'value' => $profile['is_qurban_eligible'] ? 'Ya' : 'Belum', 'good' => $profile['is_qurban_eligible']],
        ['icon' => 'syringe', 'label' => 'Vaksin terakhir', 'value' => $latestVaccine ? $date($latestVaccine) : 'Belum tercatat', 'hint' => $latestVaccine ? $relative($latestVaccine) : null],
    ];
    $facts = array_values(array_filter([
        ['icon' => 'tag', 'label' => 'Nomor anting', 'value' => $profile['tag_number'], 'mono' => true],
        $profile['breed'] ? ['icon' => $animal->species->value === 'goat' ? 'goat' : 'cow', 'label' => 'Ras', 'value' => $profile['breed']['name']] : null,
        ['icon' => 'user', 'label' => 'Jenis kelamin', 'value' => $profile['gender']['label']],
        $profile['arrived_at'] ? ['icon' => 'home', 'label' => 'Tiba di kandang', 'value' => $date($profile['arrived_at'])] : null,
    ]));
    $moreFacts = array_values(array_filter([
        $profile['coat_color'] ? ['icon' => 'sparkles', 'label' => 'Warna', 'value' => $profile['coat_color']] : null,
        ...array_map(fn ($row) => ['icon' => 'info', 'label' => $row['label'], 'value' => $row['value']], $profile['details']),
    ]));
    $categoryIcons = ['vaccination' => 'syringe', 'deworming' => 'syringe', 'medication' => 'syringe', 'illness' => 'heart-pulse'];
    $plainWeightSentence = $summary['gain_kg'] !== null && $summary['days']
        ? ($summary['gain_kg'] >= 0 ? 'Naik ' : 'Turun ').$kg(abs($summary['gain_kg'])).' dalam '.$summary['days'].' hari'.($summary['average_daily_gain_kg'] !== null ? ', sekitar '.number_format(abs($summary['average_daily_gain_kg']), 1, ',', '.').' kg per hari' : '').'.'
        : null;
    $config = [
        'slug' => $profile['slug'],
        'name' => $name,
        'tagNumber' => $profile['tag_number'],
        'weightsUrl' => 'public/animals/'.$profile['slug'].'/weights',
        'hasWeights' => $summary['records_count'] > 1,
    ];
@endphp

@extends('layouts.public', [
    'page' => 'public/animal',
    'seo' => $seo,
    'breadcrumbs' => $breadcrumbs,
    'whatsappMessage' => $whatsappMessage,
    'hideWhatsappFab' => true,
    'mainClass' => 'pb-28 lg:pb-0',
])

@section('content')
    <div class="container-page flex flex-col gap-10 pt-4 sm:pt-6" x-data="publicAnimal(@js($config))">
        @if ($viaQr)
            <x-ui.alert tone="brand" icon="qr" title="Dipindai dari QR" class="motion-safe:animate-fade-up">
                Selamat datang di {{ $farmName }}! Ini data asli ternak yang QR-nya Anda pindai di kandang.
                <x-slot:actions>
                    <div x-data="shareButton({ title: @js($name), text: @js($name.' di '.$farmName), url: @js($animal->public_url) })">
                        <x-ui.button variant="secondary" size="sm" icon="share" @click="share()">Simpan atau bagikan halaman ini</x-ui.button>
                    </div>
                </x-slot:actions>
            </x-ui.alert>
        @endif

        <div class="grid grid-cols-1 gap-8 lg:grid-cols-[1.1fr_0.9fr] lg:items-start">
            {{-- Gallery --}}
            <section aria-label="Foto {{ $name }}" class="flex flex-col gap-3" x-data="{ active: 0, count: {{ count($photos) }} }">
                <div class="relative overflow-hidden rounded-sheet bg-cream-200 shadow-card">
                    @if (count($photos))
                        <div class="flex aspect-[4/3] snap-x snap-mandatory overflow-x-auto scroll-smooth [scrollbar-width:none]" x-ref="track"
                            @scroll.debounce.80ms="active = Math.round($el.scrollLeft / $el.clientWidth)">
                            @foreach ($photos as $photo)
                                <img src="{{ $photo['url'] }}" @if ($photo['srcset']) srcset="{{ $photo['srcset'] }}" sizes="(min-width: 1024px) 55vw, 100vw" @endif
                                    alt="{{ $photo['alt'] }}" width="{{ $photo['width'] }}" height="{{ $photo['height'] }}"
                                    loading="{{ $loop->first ? 'eager' : 'lazy' }}" decoding="async" @if ($loop->first) fetchpriority="high" @endif
                                    class="size-full shrink-0 snap-center object-cover">
                            @endforeach
                        </div>
                        @if (count($photos) > 1)
                            <p class="absolute right-3 bottom-3 rounded-full bg-brand-950/70 px-3 py-1 text-sm font-semibold text-white" aria-hidden="true">
                                <span x-text="active + 1">1</span> / {{ count($photos) }}
                            </p>
                        @endif
                    @else
                        <div class="grid aspect-[4/3] max-h-56 w-full place-items-center bg-gradient-to-br from-cream-100 to-cream-300 sm:max-h-none">
                            <div class="flex flex-col items-center gap-2 text-ink-muted">
                                <x-ui.illustration :name="$animal->species->value === 'goat' ? 'goat' : 'cow'" class="max-w-32 opacity-80 sm:max-w-none sm:w-48" />
                                <p class="font-semibold">Foto segera menyusul</p>
                            </div>
                        </div>
                    @endif
                    <div class="absolute top-3 left-3"><x-animal.status-badge :status="$status" public size="lg" class="bg-white/95 shadow-sm" /></div>
                </div>
                @if (count($photos) > 1)
                    <x-ui.scroll-row label="Pilih foto" class="gap-2" :bleed="false">
                        @foreach ($photos as $photo)
                            <button type="button" class="focus-ring size-18 shrink-0 overflow-hidden rounded-xl ring-2 ring-transparent transition"
                                :class="active === {{ $loop->index }} ? 'ring-accent-500' : 'opacity-75 hover:opacity-100'"
                                @click="active = {{ $loop->index }}; $refs.track.scrollTo({ left: $refs.track.clientWidth * {{ $loop->index }}, behavior: 'smooth' })">
                                <img src="{{ $photo['thumb_url'] }}" alt="" width="72" height="72" loading="lazy" class="size-full object-cover">
                                <span class="sr-only">Foto {{ $loop->iteration }}</span>
                            </button>
                        @endforeach
                    </x-ui.scroll-row>
                @endif
            </section>

            {{-- Summary + price --}}
            <section class="flex flex-col gap-5" aria-labelledby="nama-ternak">
                <div class="flex flex-col gap-3">
                    @if ($profile['is_qurban_eligible'])
                        <div class="flex flex-wrap gap-2"><x-ui.badge tone="accent" icon="star">Siap qurban</x-ui.badge></div>
                    @endif
                    <h1 id="nama-ternak" class="text-3xl leading-tight font-extrabold text-brand-900 sm:text-4xl">{{ $name }}</h1>
                    <p class="text-ink-muted">{{ $speciesLabel }}@if ($profile['breed']) · {{ $profile['breed']['name'] }}@endif · {{ $profile['gender']['label'] }} · <span class="whitespace-nowrap">Nomor anting: <span class="font-mono font-semibold text-ink">{{ $profile['tag_number'] }}</span></span></p>
                </div>

                <dl class="grid grid-cols-2 gap-2 sm:gap-3" aria-label="Ringkasan ternak">
                    @foreach ($keyFacts as $fact)
                        <div class="flex min-w-0 flex-col gap-0.5 rounded-2xl bg-white p-3 ring-1 ring-brand-900/8 sm:p-4">
                            <dt class="flex items-center gap-1.5 text-sm font-semibold text-ink-muted"><x-ui.icon :name="$fact['icon']" class="size-4 shrink-0 text-brand-600" />{{ $fact['label'] }}</dt>
                            <dd class="text-lg leading-snug font-extrabold break-words {{ ! empty($fact['good']) ? 'text-success-700' : 'text-brand-900' }}">{{ $fact['value'] }}</dd>
                            @if (! empty($fact['hint']))
                                <dd class="text-sm text-ink-muted">{{ $fact['hint'] }}</dd>
                            @endif
                        </div>
                    @endforeach
                </dl>

                <div class="surface flex flex-col gap-4 p-5 sm:p-6">
                    <div>
                        <p class="text-sm font-semibold text-ink-muted">Harga</p>
                        <p class="nums text-3xl font-extrabold text-brand-800">{{ $profile['price_range_label'] }}</p>
                        @if ($status === 'available')
                            <p class="mt-1 text-sm text-ink-muted">Harga masih bisa dibicarakan. Tanyakan langsung lewat WhatsApp.</p>
                        @endif
                    </div>

                    @if ($status === 'booked')
                        <x-ui.alert tone="warn" title="Sudah dipesan">Ternak ini sedang dipesan pembeli lain. Kami bisa carikan yang serupa untuk Anda.
                            @if (count($similar))<a href="#judul-serupa" class="mt-1 block font-bold underline underline-offset-4">Lihat {{ count($similar) }} {{ strtolower($speciesLabel) }} serupa</a>@endif
                        </x-ui.alert>
                    @elseif ($status === 'sold')
                        <x-ui.alert tone="info" title="Sudah terjual">Ternak ini sudah dibeli. Riwayatnya tetap kami tampilkan.
                            <a href="{{ count($similar) ? '#judul-serupa' : url('/'.$animal->species->urlPrefix()) }}" class="mt-1 block font-bold underline underline-offset-4">Lihat {{ strtolower($speciesLabel) }} yang masih tersedia</a>
                        </x-ui.alert>
                    @endif

                    <div class="flex flex-col gap-3">
                        @if ($profile['whatsapp_url'])
                            <x-ui.button variant="whatsapp" size="lg" icon="whatsapp" block :href="$profile['whatsapp_url']" target="_blank" rel="noopener">
                                {{ $status === 'available' ? 'Tanya & nego via WhatsApp' : 'Tanya ternak serupa' }}
                            </x-ui.button>
                        @endif
                        @if ($profile['booking_request_allowed'])
                            <x-ui.button variant="outline" size="lg" icon="calendar" block @click="$dispatch('open-modal', 'ajukan-booking')">Ajukan booking</x-ui.button>
                        @endif
                        <div x-data="shareButton({ title: @js($name), text: @js($name.' di '.$farmName), url: @js($animal->public_url) })">
                            <x-ui.button variant="ghost" icon="share" block @click="share()">Bagikan ke keluarga / teman</x-ui.button>
                        </div>
                    </div>
                </div>

                <dl class="grid grid-cols-2 gap-2 sm:gap-3">
                    @foreach ($facts as $fact)
                        <div class="flex min-w-0 items-start gap-2.5 rounded-2xl bg-white p-3 ring-1 ring-brand-900/6">
                            <x-ui.icon :name="$fact['icon']" class="mt-0.5 size-5 shrink-0 text-brand-600" />
                            <div class="min-w-0">
                                <dt class="text-sm text-ink-muted">{{ $fact['label'] }}</dt>
                                <dd class="font-bold break-words text-ink {{ ! empty($fact['mono']) ? 'font-mono' : '' }}">{{ $fact['value'] }}</dd>
                            </div>
                        </div>
                    @endforeach
                </dl>

                @if (count($moreFacts))
                    <details class="group rounded-2xl bg-white ring-1 ring-brand-900/6">
                        <summary class="focus-ring flex min-h-12 cursor-pointer list-none items-center justify-between gap-2 rounded-2xl px-4 font-bold text-brand-900 [&::-webkit-details-marker]:hidden">
                            Detail lainnya
                            <x-ui.icon name="chevron-down" class="size-5 transition group-open:rotate-180" />
                        </summary>
                        <dl class="grid grid-cols-1 gap-3 border-t border-line p-4 min-[420px]:grid-cols-2">
                            @foreach ($moreFacts as $fact)
                                <div class="min-w-0">
                                    <dt class="text-sm text-ink-muted">{{ $fact['label'] }}</dt>
                                    <dd class="font-bold break-words text-ink">{{ $fact['value'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </details>
                @endif

                <ul class="flex flex-col gap-2 rounded-2xl bg-cream-200/60 p-4 text-sm text-ink" aria-label="Kepercayaan data">
                    @if ($lastUpdated)
                        <li class="flex items-start gap-2"><x-ui.icon name="check-circle" class="mt-0.5 size-5 shrink-0 text-success-700" />Data diperbarui {{ $date($lastUpdated) }}</li>
                    @endif
                    <li class="flex items-start gap-2"><x-ui.icon name="scale" class="mt-0.5 size-5 shrink-0 text-brand-700" />Sudah ditimbang {{ $summary['records_count'] }} kali, {{ count($history) }} catatan kesehatan</li>
                    @if ($profile['arrived_at'])
                        <li class="flex items-start gap-2"><x-ui.icon name="home" class="mt-0.5 size-5 shrink-0 text-brand-700" />Terdaftar di kandang sejak {{ $date($profile['arrived_at']) }}</li>
                    @endif
                    @if (! empty($farm['address']))
                        <li class="flex items-start gap-2"><x-ui.icon name="map-pin" class="mt-0.5 size-5 shrink-0 text-brand-700" /><span>{{ $farm['address'] }}@if (! empty($farm['google_maps_url'])) <a href="{{ $farm['google_maps_url'] }}" target="_blank" rel="noopener" class="font-semibold text-brand-800 underline underline-offset-4">Lihat lokasi</a>@endif</span></li>
                    @endif
                    @if ($soldCount > 0)
                        <li class="flex items-center gap-2"><x-ui.icon name="tag" class="size-5 shrink-0 text-brand-700" /><a href="{{ url('/terjual') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-800 underline underline-offset-4">Sudah {{ $soldCount }} ternak terjual</a></li>
                    @endif
                </ul>
            </section>
        </div>

        @if ($profile['description'])
            <section aria-labelledby="judul-cerita" class="max-w-3xl" x-reveal>
                <h2 id="judul-cerita" class="mb-2 text-2xl font-extrabold text-brand-900">Tentang {{ $name }}</h2>
                <p class="text-lg whitespace-pre-line text-ink">{{ $profile['description'] }}</p>
            </section>
        @endif

        {{-- Weight --}}
        <section aria-labelledby="judul-berat" class="flex flex-col gap-4" x-reveal>
            <div>
                <h2 id="judul-berat" class="text-2xl font-extrabold text-brand-900">Perkembangan berat</h2>
                <p class="max-w-2xl text-ink-muted">Ditimbang langsung di kandang. Angka terbaru ada di paling atas.</p>
            </div>

            @if ($summary['records_count'] === 0)
                <x-ui.card><x-ui.empty-state title="Belum ada catatan timbang" illustration="empty-box" compact>Berat akan muncul di sini setelah ternak ditimbang.</x-ui.empty-state></x-ui.card>
            @else
                @if ($plainWeightSentence)
                    <p class="text-lg font-semibold text-brand-900">{{ $plainWeightSentence }}</p>
                @endif
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.stat-tile label="Berat terbaru" :value="$kg($summary['latest_kg'])" icon="scale" :hint="$date($summary['latest_at'])" />
                    @if ($summary['gain_kg'] !== null)
                        <x-ui.stat-tile label="Naik sejak awal" :value="($summary['gain_kg'] >= 0 ? '+' : '').$kg($summary['gain_kg'])" icon="chart" :hint="'dalam '.$summary['days'].' hari'" tone="success" />
                    @endif
                </div>

                @if ($summary['records_count'] > 1)
                    <x-ui.card padding="sm">
                        <div class="relative h-56 sm:h-80" x-intersect.once="loadChart()">
                            <div x-show="chartState === 'loading'" class="absolute inset-0"><x-ui.skeleton variant="chart" /></div>
                            <div x-show="chartState === 'error'" x-cloak class="absolute inset-0 grid place-items-center text-center">
                                <div class="flex flex-col items-center gap-3">
                                    <p class="text-ink-muted">Grafik gagal dimuat.</p>
                                    <x-ui.button size="sm" variant="secondary" icon="refresh" @click="loadChart(true)">Coba lagi</x-ui.button>
                                </div>
                            </div>
                            <canvas x-ref="chart" role="img" aria-label="Grafik perkembangan berat {{ $name }}" x-show="chartState === 'ready'" x-cloak></canvas>
                        </div>
                    </x-ui.card>
                @endif

                <x-ui.card padding="none" class="max-w-3xl">
                    <ol class="divide-y divide-line">
                        @php $previous = null; $rows = []; @endphp
                        @foreach ($weights as $record)
                            @php
                                $rows[] = ['record' => $record, 'change' => $previous === null ? null : (float) $record->weight_kg - $previous];
                                $previous = (float) $record->weight_kg;
                            @endphp
                        @endforeach
                        @foreach (array_reverse($rows) as $row)
                            <li class="flex items-center justify-between gap-4 px-4 py-3 sm:px-6">
                                <div>
                                    <p class="font-semibold text-ink">{{ $date($row['record']->weighed_at) }}</p>
                                    @if ($row['record']->note)
                                        <p class="text-sm text-ink-muted">{{ $row['record']->note }}</p>
                                    @endif
                                </div>
                                <div class="text-right">
                                    <p class="nums text-lg font-extrabold text-brand-900">{{ $kg($row['record']->weight_kg) }}</p>
                                    @if ($row['change'] !== null)
                                        <p class="nums text-sm font-semibold {{ $row['change'] >= 0 ? 'text-success-700' : 'text-danger-700' }}">{{ ($row['change'] >= 0 ? '+' : '').$kg($row['change']) }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </x-ui.card>
            @endif
        </section>

        {{-- Health --}}
        <section aria-labelledby="judul-kesehatan" class="flex flex-col gap-4" x-reveal>
            <div>
                <h2 id="judul-kesehatan" class="text-2xl font-extrabold text-brand-900">Riwayat & jadwal kesehatan</h2>
                <p class="max-w-2xl text-ink-muted">Vaksin, obat, vitamin, dan perawatan yang sudah dan akan diberikan.</p>
            </div>

            @if (count($upcoming))
                <div class="flex flex-col gap-3">
                    <h3 class="font-bold text-brand-900">Jadwal berikutnya</h3>
                    <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach ($upcoming as $record)
                            <li class="flex items-start gap-3 rounded-2xl bg-info-50 p-4 ring-1 ring-info-100">
                                <x-ui.icon :name="$categoryIcons[$record['category']['value']] ?? 'calendar'" class="mt-0.5 size-6 shrink-0 text-info-700" />
                                <div>
                                    <p class="font-bold text-ink">{{ $record['title'] }}</p>
                                    <p class="text-sm text-ink-muted">{{ $record['category']['label'] }} · {{ $date($record['scheduled_for']) }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (count($history))
                <ol class="relative flex max-w-3xl flex-col gap-4 border-l-2 border-brand-100 pl-6">
                    @foreach ($history as $record)
                        <li class="relative">
                            <span class="absolute top-1.5 -left-[33px] grid size-4 place-items-center rounded-full bg-brand-600 ring-4 ring-cream-100" aria-hidden="true"></span>
                            <p class="text-sm font-semibold text-ink-muted">{{ $date($record['performed_at']) }}</p>
                            <p class="font-bold text-ink">{{ $record['title'] }}</p>
                            <div class="mt-1 flex flex-wrap gap-2">
                                <x-ui.badge size="sm" :tone="$record['category']['tone']" :icon="$categoryIcons[$record['category']['value']] ?? 'heart-pulse'">{{ $record['category']['label'] }}</x-ui.badge>
                                @if ($record['product_or_dose'])
                                    <x-ui.badge size="sm">{{ $record['product_or_dose'] }}</x-ui.badge>
                                @endif
                            </div>
                            @if ($record['description'])
                                <p class="mt-1 text-ink-muted">{{ $record['description'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @elseif (! count($upcoming))
                <x-ui.card><x-ui.empty-state title="Belum ada catatan kesehatan" illustration="empty-box" compact>Catatan vaksin dan perawatan akan muncul di sini.</x-ui.empty-state></x-ui.card>
            @endif
        </section>

        @if (count($similar))
            <section aria-labelledby="judul-serupa" class="flex flex-col gap-4">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <h2 id="judul-serupa" class="text-2xl font-extrabold text-brand-900">Ternak serupa</h2>
                    <x-ui.button variant="outline" size="sm" href="{{ url('/'.$animal->species->urlPrefix()) }}" icon-right="arrow-right">Semua {{ strtolower($speciesLabel) }}</x-ui.button>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4" x-reveal.stagger>
                    @foreach ($similar as $card)
                        <x-animal.card :animal="$card" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Sticky mobile action bar --}}
        @if ($profile['whatsapp_url'] || $profile['booking_request_allowed'])
            <div data-bottom-bar class="safe-bottom fixed inset-x-0 bottom-0 z-30 border-t border-brand-900/10 bg-cream-50/95 px-4 pt-3 pb-3 backdrop-blur lg:hidden" data-print-hide>
                <div class="flex gap-3">
                    @if ($profile['whatsapp_url'])
                        <x-ui.button variant="whatsapp" icon="whatsapp" class="min-w-0 flex-[2]" :href="$profile['whatsapp_url']" target="_blank" rel="noopener">WhatsApp</x-ui.button>
                    @endif
                    @if ($profile['booking_request_allowed'])
                        <x-ui.button variant="outline" class="min-w-0 flex-1" @click="$dispatch('open-modal', 'ajukan-booking')">Booking</x-ui.button>
                    @endif
                </div>
            </div>
        @endif

        @if ($profile['booking_request_allowed'])
            <x-ui.modal name="ajukan-booking" title="Ajukan booking" description="Kami akan menghubungi Anda lewat WhatsApp untuk memastikan.">
                <div x-show="!booking.sent">
                    <div class="mb-5 flex items-center gap-3 rounded-2xl bg-cream-200/70 p-3">
                        <x-ui.icon :name="$animal->species->value === 'goat' ? 'goat' : 'cow'" class="size-8 text-brand-700" />
                        <div>
                            <p class="font-bold text-brand-900">{{ $name }}</p>
                            <p class="text-sm text-ink-muted">No. {{ $profile['tag_number'] }} · {{ $profile['price_range_label'] }}</p>
                        </div>
                    </div>
                    <form id="form-booking" class="flex flex-col gap-4" @submit.prevent="submitBooking()" novalidate>
                        <x-form.input name="name" label="Nama Anda" required autocomplete="name" x-model="booking.form.name" alpine-error="booking.errors.name" />
                        <x-form.input name="whatsapp" label="Nomor WhatsApp" type="tel" inputmode="tel" required autocomplete="tel" placeholder="contoh 0812 3456 7890"
                            hint="Mulai dengan 08 atau 62. Nomor ini hanya dipakai untuk menghubungi Anda." @input="validatePhone()" x-model="booking.form.whatsapp" alpine-error="booking.errors.whatsapp" />
                        <x-form.input name="address" label="Kota / kabupaten" required autocomplete="address-level2" placeholder="contoh Kab. Malang"
                            hint="Cukup kota atau kabupaten, untuk memperkirakan pengantaran." x-model="booking.form.address" alpine-error="booking.errors.address" />
                        <x-form.textarea name="message" label="Pesan" optional rows="3" placeholder="Misalnya: mau lihat langsung hari Sabtu" x-model="booking.form.message" alpine-error="booking.errors.message" />
                        <p x-show="booking.errorMessage" x-cloak class="rounded-xl bg-danger-50 p-3 text-danger-700" role="alert" x-text="booking.errorMessage"></p>
                        <p class="text-sm text-ink-muted">Dengan menekan Kirim, Anda mengajukan booking untuk <strong>{{ $name }}</strong>. Ini belum pembayaran. Peternak akan menghubungi Anda untuk membahas uang muka.</p>
                    </form>
                </div>
                <div x-show="booking.sent" x-cloak class="flex flex-col items-center gap-3 py-6 text-center motion-safe:animate-pop">
                    <span class="grid size-16 place-items-center rounded-full bg-success-50 text-success-700"><x-ui.icon name="check-circle" class="size-10" /></span>
                    <p class="text-xl font-bold text-brand-900">Permintaan booking terkirim</p>
                    <p class="text-ink-muted">Terima kasih! Kami akan menghubungi Anda lewat WhatsApp secepatnya untuk {{ $name }}.</p>
                    @if ($profile['whatsapp_url'])
                        <x-ui.button variant="whatsapp" size="lg" icon="whatsapp" block :href="$profile['whatsapp_url']" target="_blank" rel="noopener">Lanjut chat WhatsApp</x-ui.button>
                    @endif
                </div>
                <x-slot:footer>
                    <x-ui.button x-show="!booking.sent" type="submit" form="form-booking" size="lg" block icon="check" loading-when="booking.sending">Kirim permintaan booking</x-ui.button>
                    <x-ui.button x-show="booking.sent" x-cloak size="lg" block variant="secondary" @click="$dispatch('close-modal', 'ajukan-booking')">Tutup</x-ui.button>
                </x-slot:footer>
            </x-ui.modal>
        @endif
    </div>
@endsection
