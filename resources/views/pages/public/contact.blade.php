{{--
    /kontak — contact & location page.
    Data (App\Services\Public\ContactPageService::page()): $farmName, $farm (settings), $whatsapp {number, display, url}|null,
    $whatsappMessage, $phone {display, href}|null, $mapEmbedUrl, $visitSteps, $buySteps, $faq; plus $seo.
--}}
@php
    $breadcrumbs = [['label' => 'Beranda', 'url' => url('/')], ['label' => 'Kontak']];
    $address = $farm['address'] ?? null;
    $mapsUrl = $farm['google_maps_url'] ?? null;
    $directionsUrl = $mapsUrl ?: ($address ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($address) : null);
    $channels = array_values(array_filter([
        $phone ? ['icon' => 'phone', 'label' => 'Telepon', 'value' => $phone['display'], 'href' => $phone['href'], 'external' => false] : null,
        ($farm['contact_email'] ?? null) ? ['icon' => 'mail', 'label' => 'Email', 'value' => $farm['contact_email'], 'href' => 'mailto:'.$farm['contact_email'], 'external' => false] : null,
        ($farm['instagram_url'] ?? null) ? ['icon' => 'instagram', 'label' => 'Instagram', 'value' => preg_replace('#^https?://(www\.)?#', '', rtrim($farm['instagram_url'], '/')), 'href' => $farm['instagram_url'], 'external' => true] : null,
    ]));
@endphp

@extends('layouts.public', ['page' => 'public/contact', 'seo' => $seo, 'breadcrumbs' => $breadcrumbs, 'farm' => $farm, 'whatsappMessage' => $whatsappMessage])

@section('content')
    <div class="container-page flex flex-col gap-12 pt-4 sm:gap-16 sm:pt-6">
        <header class="flex max-w-3xl flex-col gap-3">
            <p class="text-sm font-bold tracking-wide text-accent-700 uppercase">Kontak &amp; lokasi</p>
            <h1 class="text-3xl font-extrabold text-brand-900 sm:text-4xl">Datang ke kandang atau tanya dulu lewat WhatsApp</h1>
            <p class="text-lg text-ink-muted">
                Kami senang ditanya soal harga, ternak qurban, atau jadwal kunjungan. Pesan WhatsApp biasanya kami balas di hari yang sama.
            </p>
        </header>

        <section aria-labelledby="judul-hubungi" class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:items-start">
            <h2 id="judul-hubungi" class="sr-only">Cara menghubungi {{ $farmName }}</h2>

            <div class="flex flex-col gap-4">
                @if ($whatsapp)
                    <div class="flex flex-col gap-4 rounded-sheet bg-brand-800 p-6 text-white sm:p-7">
                        <div class="flex items-center gap-3">
                            <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-white/10"><x-ui.icon name="whatsapp" class="size-7" /></span>
                            <div>
                                <p class="text-sm text-white/75">Paling cepat lewat WhatsApp</p>
                                <p class="nums text-xl font-bold">{{ $whatsapp['display'] }}</p>
                            </div>
                        </div>
                        <x-ui.button variant="whatsapp" icon="whatsapp" size="lg" block :href="$whatsapp['url']" target="_blank" rel="noopener">Chat WhatsApp sekarang</x-ui.button>
                        <p class="text-sm text-white/75">Pesan pembuka sudah kami tuliskan, tinggal kirim.</p>
                    </div>
                @endif

                <dl class="surface flex flex-col divide-y divide-brand-900/8">
                    @if ($address)
                        <div class="flex gap-4 p-5">
                            <dt class="shrink-0"><span class="grid size-11 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-ui.icon name="map-pin" class="size-6" /></span><span class="sr-only">Alamat</span></dt>
                            <dd class="flex min-w-0 flex-col gap-2">
                                <span class="font-semibold text-brand-900">{{ $address }}</span>
                                @if ($directionsUrl)
                                    <a href="{{ $directionsUrl }}" target="_blank" rel="noopener" class="focus-ring inline-flex min-h-11 w-fit items-center gap-1.5 rounded font-bold text-brand-800 underline underline-offset-4 hover:text-brand-950">
                                        Petunjuk arah <x-ui.icon name="external" class="size-4" />
                                    </a>
                                @endif
                            </dd>
                        </div>
                    @endif
                    @if ($farm['opening_hours'] ?? null)
                        <div class="flex gap-4 p-5">
                            <dt class="shrink-0"><span class="grid size-11 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-ui.icon name="clock" class="size-6" /></span><span class="sr-only">Jam kunjung</span></dt>
                            <dd class="flex flex-col"><span class="text-sm text-ink-muted">Jam kunjung</span><span class="font-semibold text-brand-900">{{ $farm['opening_hours'] }}</span></dd>
                        </div>
                    @endif
                    @foreach ($channels as $channel)
                        <div class="flex gap-4 p-5">
                            <dt class="shrink-0"><span class="grid size-11 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-ui.icon :name="$channel['icon']" class="size-6" /></span><span class="sr-only">{{ $channel['label'] }}</span></dt>
                            <dd class="flex min-w-0 flex-col">
                                <span class="text-sm text-ink-muted">{{ $channel['label'] }}</span>
                                <a href="{{ $channel['href'] }}" @if ($channel['external']) target="_blank" rel="noopener" @endif
                                    class="focus-ring w-fit rounded font-semibold break-all text-brand-900 underline-offset-4 hover:underline">{{ $channel['value'] }}</a>
                            </dd>
                        </div>
                    @endforeach
                    @if (! $address && ! ($farm['opening_hours'] ?? null) && $channels === [] && ! $whatsapp)
                        <div class="p-5 text-ink-muted">Kontak peternakan sedang kami lengkapi. Silakan kembali lagi nanti.</div>
                    @endif
                </dl>
            </div>

            <div class="flex flex-col gap-3">
                @if ($mapEmbedUrl)
                    <div class="overflow-hidden rounded-sheet bg-cream-200 shadow-card ring-1 ring-brand-900/8">
                        <iframe src="{{ $mapEmbedUrl }}" title="Peta lokasi {{ $farmName }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                            class="block aspect-[4/3] w-full border-0 lg:aspect-[16/11]" allowfullscreen></iframe>
                    </div>
                    @if ($directionsUrl)
                        <p class="text-sm text-ink-muted">Peta tidak muncul? <a href="{{ $directionsUrl }}" target="_blank" rel="noopener" class="focus-ring rounded font-semibold text-brand-800 underline underline-offset-4">Buka di Google Maps</a></p>
                    @endif
                @else
                    <div class="flex aspect-[4/3] flex-col items-center justify-center gap-3 rounded-sheet bg-cream-200/70 p-6 text-center ring-1 ring-brand-900/8">
                        <x-ui.illustration name="barn" class="w-36" />
                        <p class="max-w-xs text-ink-muted">Peta lokasi belum tersedia. Tanyakan arah ke peternakan lewat WhatsApp.</p>
                    </div>
                @endif
            </div>
        </section>

        <section id="cara-berkunjung" aria-labelledby="judul-berkunjung" class="scroll-mt-24">
            <div class="mb-6 max-w-2xl">
                <p class="text-sm font-bold tracking-wide text-accent-700 uppercase">Ke peternakan</p>
                <h2 id="judul-berkunjung" class="text-2xl font-extrabold text-brand-900 sm:text-3xl">Cara berkunjung</h2>
            </div>
            <ol class="grid grid-cols-1 gap-4 sm:grid-cols-2" x-reveal.stagger>
                @foreach ($visitSteps as $step)
                    <li class="surface flex gap-4 p-5">
                        <span class="grid size-11 shrink-0 place-items-center rounded-full bg-accent-100 text-lg font-extrabold text-accent-800" aria-hidden="true">{{ $loop->iteration }}</span>
                        <div class="flex flex-col gap-1">
                            <h3 class="text-lg font-bold text-brand-900"><span class="sr-only">Langkah {{ $loop->iteration }}: </span>{{ $step['title'] }}</h3>
                            <p class="text-ink-muted">{{ $step['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        <section id="cara-membeli" aria-labelledby="judul-membeli" class="scroll-mt-24">
            <div class="mb-6 max-w-2xl">
                <p class="text-sm font-bold tracking-wide text-accent-700 uppercase">Mudah dan jelas</p>
                <h2 id="judul-membeli" class="text-2xl font-extrabold text-brand-900 sm:text-3xl">Cara membeli</h2>
            </div>
            <ol class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4" x-reveal.stagger>
                @foreach ($buySteps as $step)
                    <li class="surface flex flex-col gap-3 p-5">
                        <span class="flex items-center gap-3">
                            <span class="grid size-11 place-items-center rounded-full bg-brand-800 text-lg font-extrabold text-white" aria-hidden="true">{{ $loop->iteration }}</span>
                            <x-ui.icon :name="$step['icon']" class="size-6 text-accent-600" />
                        </span>
                        <h3 class="text-lg font-bold text-brand-900"><span class="sr-only">Langkah {{ $loop->iteration }}: </span>{{ $step['title'] }}</h3>
                        <p class="text-ink-muted">{{ $step['text'] }}</p>
                    </li>
                @endforeach
            </ol>
            <div class="mt-6 flex flex-wrap gap-3">
                <x-ui.button href="{{ url('/sapi') }}" icon="cow" size="lg">Lihat sapi</x-ui.button>
                <x-ui.button href="{{ url('/kambing') }}" icon="goat" size="lg" variant="outline">Lihat kambing</x-ui.button>
            </div>
        </section>

        <section id="tanya-jawab" aria-labelledby="judul-faq" class="scroll-mt-24 grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,4fr)_minmax(0,8fr)]">
            <div class="flex flex-col gap-3">
                <p class="text-sm font-bold tracking-wide text-accent-700 uppercase">Tanya jawab</p>
                <h2 id="judul-faq" class="text-2xl font-extrabold text-brand-900 sm:text-3xl">Pertanyaan yang sering diajukan</h2>
                <p class="text-ink-muted">Pertanyaan Anda tidak ada di sini? Tanyakan saja, kami bantu jawab.</p>
                @if ($whatsapp)
                    <x-ui.whatsapp-button :number="$whatsapp['number']" :message="$whatsappMessage" label="Tanya lewat WhatsApp" class="w-fit" />
                @endif
            </div>
            <div class="surface flex flex-col divide-y divide-brand-900/8">
                @foreach ($faq as $item)
                    <details class="group" @if ($loop->first) open @endif>
                        <summary class="focus-ring flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 rounded-xl px-5 py-4 text-lg font-bold text-brand-900 [&::-webkit-details-marker]:hidden">
                            {{ $item['question'] }}
                            <x-ui.icon name="chevron-down" class="size-5 shrink-0 text-ink-muted transition-transform group-open:rotate-180 motion-reduce:transition-none" />
                        </summary>
                        <p class="px-5 pb-5 text-ink-muted">{{ $item['answer'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    </div>
@endsection
