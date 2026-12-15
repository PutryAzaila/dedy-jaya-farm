{{--
    /cari — smart search page (SEARCH module).
    Data: $query, $result (App\Data\Search\SearchResult), $cards (public card arrays), $explanation
    (query, interpretation, suggestion, relaxed, relaxed_message, hint, facets, examples),
    $nextApiUrl / $nextPageUrl, $whatsapp, $farmName, $seo.
    First page is server-rendered (shareable, crawlable, results noindex); "Muat lagi" and the
    typeahead use /api/v1/search (resources/js/pages/public/search.js).
--}}
@php
    $total = $result->animals->total();
    $hasQuery = $query !== '';
    $suggestion = $explanation['suggestion'];
    $chips = $explanation['interpretation'];
    $whatsappMessage = $hasQuery
        ? 'Halo '.$farmName.', saya mencari "'.\Illuminate\Support\Str::limit($query, 80).'". Apakah ada stoknya?'
        : 'Halo '.$farmName.', saya ingin bertanya stok sapi/kambing.';
    $withoutSpecies = $result->parsed->withoutRole('species');
    $facetLinks = collect($explanation['facets'])->map(fn (array $facet): array => $facet + [
        'url' => route('search', ['q' => trim($withoutSpecies.' '.mb_strtolower($facet['label']))]),
        'active' => $result->parsed->species?->value === $facet['value'],
    ]);
    $chipPrefixes = ['species' => 'Jenis', 'breed' => 'Ras', 'gender' => 'Kelamin', 'status' => 'Status', 'price' => 'Harga', 'weight' => null, 'age' => null, 'code' => null, 'qurban' => null, 'sort' => 'Urutan'];
    $parsed = $result->parsed;
    $editQuery = array_filter([
        'species' => $parsed->species?->value,
        'gender' => $parsed->gender?->value,
        'qurban' => $parsed->wantsQurban ? 1 : null,
        'price_min' => $parsed->priceMin,
        'price_max' => $parsed->priceMax,
        'weight_min' => $parsed->weightMin,
        'weight_max' => $parsed->weightMax,
    ], fn ($value) => $value !== null);
    $config = [
        'query' => $query,
        'nextUrl' => $nextApiUrl,
        'total' => $total,
        'ssrCount' => count($cards),
    ];
    $breadcrumbs = [['label' => 'Beranda', 'url' => url('/')], ['label' => 'Cari']];
@endphp

@extends('layouts.public', ['page' => 'public/search', 'seo' => $seo, 'breadcrumbs' => $breadcrumbs, 'whatsappMessage' => $whatsappMessage])

@section('content')
    <div class="container-page flex flex-col gap-6 pt-4 sm:pt-6" x-data="searchResults(@js($config))">
        <header class="flex flex-col gap-4">
            <div class="flex flex-col gap-1">
                <h1 class="text-3xl font-extrabold text-brand-900 sm:text-4xl">{{ $hasQuery ? 'Hasil pencarian' : 'Cari sapi atau kambing' }}</h1>
                <p class="max-w-2xl text-lg text-ink-muted">
                    @if ($hasQuery)
                        Tulis saja seperti chat, misalnya jenis, ras, jantan/betina, atau kisaran harga.
                    @else
                        Tulis yang Anda cari dengan kata sehari-hari. Kami yang mencarikan.
                    @endif
                </p>
            </div>

            <x-search.box :value="$query" id="cari-ternak" :autofocus="! $hasQuery" class="max-w-2xl" />

            @if ($hasQuery && $suggestion && $suggestion['applied'])
                <x-ui.alert tone="info" icon="sparkles" class="motion-safe:animate-fade-up">
                    Menampilkan hasil untuk <strong>“{{ $suggestion['query'] }}”</strong>.
                    Tidak ada hasil untuk “{{ $query }}”.
                </x-ui.alert>
            @elseif ($hasQuery && $suggestion && mb_strtolower(trim($suggestion['query'])) !== mb_strtolower(trim($query)))
                <p class="text-lg text-ink-muted">
                    Maksud Anda:
                    <a href="{{ route('search', ['q' => $suggestion['query']]) }}" class="focus-ring rounded font-bold text-brand-800 underline underline-offset-4 hover:text-brand-950">{{ $suggestion['query'] }}</a>?
                </p>
            @endif

            @if ($explanation['hint'])
                <x-ui.alert tone="warn" icon="info">
                    {{ $explanation['hint'] }}
                    @if ($result->parsed->asksForSold)
                        <a href="{{ url('/terjual') }}" class="focus-ring ml-1 rounded font-bold underline underline-offset-4">Lihat yang sudah terjual</a>
                    @endif
                </x-ui.alert>
            @endif

            @if ($chips !== [])
                <div class="flex flex-col gap-2">
                    <p class="text-sm font-bold text-ink-muted">Yang kami pahami dari pencarian Anda:</p>
                    <ul class="flex flex-wrap gap-2" aria-label="Arti pencarian">
                        @foreach ($chips as $chip)
                            <li class="motion-safe:animate-fade-up" style="animation-delay: {{ $loop->index * 40 }}ms">
                                <a href="{{ route('search', array_filter(['q' => $chip['remove_query']])) }}"
                                    class="focus-ring inline-flex min-h-11 items-center gap-1.5 rounded-full bg-brand-50 px-4 text-base font-semibold text-brand-800 ring-1 ring-brand-200 transition hover:bg-brand-100">
                                    <span>@if (! empty($chipPrefixes[$chip['key']])){{ $chipPrefixes[$chip['key']] }}: @endif{{ $chip['label'] }}</span>
                                    <x-ui.icon name="x" class="size-4" /><span class="sr-only">Hapus “{{ $chip['label'] }}” dari pencarian</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ url('/katalog').($editQuery ? '?'.http_build_query($editQuery) : '') }}" class="focus-ring inline-flex min-h-11 w-fit items-center gap-2 rounded-full px-2 font-bold text-brand-800 underline underline-offset-4 hover:text-brand-950">
                        <x-ui.icon name="filter" class="size-5" />Ubah di filter katalog
                    </a>
                </div>
            @endif
        </header>

        @if ($hasQuery && $total > 0)
            <x-ui.scroll-row as="nav" label="Saring jenis ternak" class="gap-2">
                <a href="{{ route('search', array_filter(['q' => $withoutSpecies])) }}" @if (! $result->parsed->species) aria-current="page" @endif
                    class="focus-ring tap inline-flex shrink-0 items-center gap-2 rounded-full border border-brand-900/10 bg-white px-5 font-semibold text-brand-900 transition hover:bg-brand-50 aria-[current=page]:border-brand-800 aria-[current=page]:bg-brand-800 aria-[current=page]:text-white">
                    <x-ui.icon name="grid" class="size-5" />Semua
                </a>
                @foreach ($facetLinks as $facet)
                    <a href="{{ $facet['url'] }}" @if ($facet['active']) aria-current="page" @endif
                        class="focus-ring tap inline-flex shrink-0 items-center gap-2 rounded-full border border-brand-900/10 bg-white px-5 font-semibold text-brand-900 transition hover:bg-brand-50 aria-[current=page]:border-brand-800 aria-[current=page]:bg-brand-800 aria-[current=page]:text-white">
                        <x-ui.icon :name="$facet['value'] === 'goat' ? 'goat' : 'cow'" class="size-5" />{{ $facet['label'] }}
                        <span class="nums rounded-full bg-cream-200 px-2 text-sm text-ink-muted">{{ $facet['count'] }}</span>
                    </a>
                @endforeach
            </x-ui.scroll-row>
        @endif

        <section aria-labelledby="judul-hasil" class="flex flex-col gap-4">
            @if ($total > 0)
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <h2 id="judul-hasil" class="text-xl font-bold text-brand-900">
                        @if (! $hasQuery)
                            Ternak terbaru
                        @elseif ($explanation['relaxed'])
                            {{ $explanation['relaxed_message'] }}
                        @else
                            {{ number_format($total, 0, ',', '.') }} ternak ditemukan
                        @endif
                    </h2>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($cards as $card)
                        <x-animal.card :animal="$card" :priority="$loop->first" />
                        @if ($explanation['relaxed'] && $loop->iteration === min(3, count($cards)))
                            <div class="col-span-full flex flex-col items-start gap-3 rounded-sheet bg-white p-5 ring-1 ring-brand-900/10 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-lg font-bold text-brand-900">Belum ada yang pas?</p>
                                    <p class="text-ink-muted">Tanyakan stok ke peternak, kami bantu carikan.</p>
                                </div>
                                <x-ui.whatsapp-button :number="$whatsapp" :message="$whatsappMessage" label="Tanya stok ke peternak" />
                            </div>
                        @endif
                    @endforeach
                    <template x-for="animal in items" :key="animal.id"><x-animal.card-template /></template>
                    <template x-if="loading">
                        <div class="contents" aria-busy="true"><x-ui.skeleton variant="animal-card" :count="4" /></div>
                    </template>
                </div>

                <div x-show="error" x-cloak>
                    <x-ui.card>
                        <x-ui.empty-state title="Hasil berikutnya gagal dimuat" illustration="broken-fence" compact>
                            Periksa sinyal internet, lalu coba lagi.
                            <x-slot:actions><x-ui.button icon="refresh" @click="more()">Coba lagi</x-ui.button></x-slot:actions>
                        </x-ui.empty-state>
                    </x-ui.card>
                </div>

                @if ($nextPageUrl)
                    <div class="mt-4 flex flex-col items-center gap-2" x-show="hasMore && !error">
                        <a href="{{ $nextPageUrl }}" @click.prevent="more()" :aria-disabled="loading.toString()"
                            class="focus-ring inline-flex min-h-14 items-center gap-2 rounded-control border-2 border-brand-800 bg-white px-8 text-lg font-bold text-brand-800 transition hover:bg-brand-50">
                            <x-ui.icon name="chevron-down" class="size-5" />
                            <span x-text="loading ? 'Memuat…' : 'Muat lagi'">Muat lagi</span>
                        </a>
                        <p class="text-sm text-ink-muted" aria-live="polite" x-text="shownText">Menampilkan {{ count($cards) }} dari {{ $total }} ternak</p>
                    </div>
                @endif
            @else
                <h2 id="judul-hasil" class="sr-only">Hasil pencarian</h2>
                <x-ui.card>
                    <x-ui.empty-state title="Belum ada ternak yang cocok" illustration="magnifier">
                        @if ($hasQuery)
                            Kami belum punya ternak untuk “{{ \Illuminate\Support\Str::limit($query, 60) }}”. Stok sering berganti — tanyakan langsung ke peternak, atau coba kata lain.
                        @else
                            Ternak baru sedang kami siapkan. Tanyakan stok terbaru lewat WhatsApp.
                        @endif
                        <x-slot:actions>
                            <x-ui.whatsapp-button :number="$whatsapp" :message="$whatsappMessage" label="Tanya stok ke peternak" />
                            <x-ui.button variant="outline" href="{{ url('/katalog') }}" icon="grid">Lihat semua ternak</x-ui.button>
                        </x-slot:actions>
                    </x-ui.empty-state>
                </x-ui.card>
            @endif
        </section>

        @if (! $hasQuery)
            <section x-show="recent.length" x-cloak aria-labelledby="judul-terakhir" class="flex flex-col gap-3">
                <h2 id="judul-terakhir" class="text-lg font-bold text-brand-900">Pencarian terakhir Anda</h2>
                <ul class="flex flex-wrap gap-2">
                    <template x-for="item in recent" :key="item">
                        <li>
                            <a :href="recentUrl(item)" class="focus-ring inline-flex min-h-12 items-center gap-2 rounded-full bg-white px-5 font-semibold text-brand-900 shadow-card ring-1 ring-brand-900/10 transition hover:bg-brand-50">
                                <x-ui.icon name="clock" class="size-4 text-ink-muted" /><span x-text="item"></span>
                            </a>
                        </li>
                    </template>
                </ul>
            </section>
        @endif

        @if (! $hasQuery || $total === 0)
            <section aria-labelledby="judul-contoh" class="flex flex-col gap-3">
                <h2 id="judul-contoh" class="text-lg font-bold text-brand-900">Contoh pencarian</h2>
                <ul class="flex flex-wrap gap-2">
                    @foreach ($explanation['examples'] as $example)
                        <li>
                            <a href="{{ route('search', ['q' => $example]) }}" x-reveal
                                class="focus-ring inline-flex min-h-12 items-center gap-2 rounded-full bg-white px-5 font-semibold text-brand-900 shadow-card ring-1 ring-brand-900/10 transition hover:-translate-y-0.5 hover:bg-brand-50 motion-reduce:hover:translate-y-0">
                                <x-ui.icon name="search" class="size-4 text-ink-muted" />{{ $example }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($hasQuery && $total > 0 && ! $explanation['relaxed'])
            <x-ui.card class="flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-lg font-bold text-brand-900">Belum menemukan yang pas?</p>
                    <p class="text-ink-muted">Ceritakan saja yang Anda cari, peternak akan membantu.</p>
                </div>
                <x-ui.whatsapp-button :number="$whatsapp" :message="$whatsappMessage" label="Tanya stok ke peternak" />
            </x-ui.card>
        @endif
    </div>
@endsection
