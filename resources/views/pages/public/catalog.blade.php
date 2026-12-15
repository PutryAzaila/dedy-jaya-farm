{{--
    Species catalog: /sapi and /kambing (smart search scoped to the species + filters).
    Data: $species (Species), $query, $filters (SearchFilters), $result (SearchResult), $cards (card arrays),
    $explanation (SearchResultCollection::explanation()), $nextPageUrl, $breeds, $sorts, $genders,
    $whatsapp, $whatsappMessage, $seo.
    The first page is server-rendered; typing, filters and "Muat lagi" use GET /api/v1/search
    (resources/js/pages/public/catalog.js). Without JS the toolbar is a plain GET form.
--}}
@php
    $noun = strtolower($species->label());
    $basePath = url('/'.$species->urlPrefix());
    $total = $result->animals->total();
    $narrowed = $query !== '' || $filters->isFiltered();
    $suggestion = $explanation['suggestion'];
    $otherSpecies = $explanation['other_species'];
    $breadcrumbs = [['label' => 'Beranda', 'url' => url('/')], ['label' => $species->label()]];
    $isCow = $species === \App\Enums\Species::Cow;
    $pricePresets = $isCow
        ? [
            ['label' => 'Di bawah 15 juta', 'min' => null, 'max' => 15000000],
            ['label' => '15 – 25 juta', 'min' => 15000000, 'max' => 25000000],
            ['label' => '25 – 40 juta', 'min' => 25000000, 'max' => 40000000],
            ['label' => 'Di atas 40 juta', 'min' => 40000000, 'max' => null],
        ]
        : [
            ['label' => 'Di bawah 3 juta', 'min' => null, 'max' => 3000000],
            ['label' => '3 – 5 juta', 'min' => 3000000, 'max' => 5000000],
            ['label' => '5 – 8 juta', 'min' => 5000000, 'max' => 8000000],
            ['label' => 'Di atas 8 juta', 'min' => 8000000, 'max' => null],
        ];
    $agePresets = $isCow
        ? [
            ['label' => 'Di bawah 1 tahun', 'min' => null, 'max' => 11],
            ['label' => '1 – 2 tahun', 'min' => 12, 'max' => 23],
            ['label' => '2 – 3 tahun', 'min' => 24, 'max' => 35],
            ['label' => 'Di atas 3 tahun', 'min' => 36, 'max' => null],
        ]
        : [
            ['label' => 'Di bawah 6 bulan', 'min' => null, 'max' => 5],
            ['label' => '6 – 12 bulan', 'min' => 6, 'max' => 11],
            ['label' => '1 – 2 tahun', 'min' => 12, 'max' => 23],
            ['label' => 'Di atas 2 tahun', 'min' => 24, 'max' => null],
        ];
    $sortOptions = ['' => 'Paling sesuai'] + collect($sorts)->mapWithKeys(fn ($sort) => [$sort['value'] => $sort['label']])->all();
    $genderOptions = ['' => 'Semua'] + collect($genders)->mapWithKeys(fn ($gender) => [$gender['value'] => $gender['label']])->all();
    $statusOptions = ['' => 'Semua', 'available' => 'Tersedia', 'booked' => 'Sudah dipesan'];
    $chipPrefixes = ['breed' => 'Ras', 'gender' => 'Kelamin', 'status' => 'Status', 'price' => 'Harga', 'sort' => 'Urutan'];
    $heading = match (true) {
        $explanation['relaxed'] => $explanation['relaxed_message'],
        $narrowed => 'Hasil yang cocok',
        default => $species->label().' terbaru',
    };
    $config = [
        'species' => $species->value,
        'noun' => $noun,
        'basePath' => $basePath,
        'q' => $query,
        'filters' => (object) $filters->toQuery(),
        'page' => $result->animals->currentPage(),
        'lastPage' => $result->animals->lastPage(),
        'total' => $total,
        'ssrCount' => count($cards),
        'breeds' => $breeds,
        'pricePresets' => $pricePresets,
        'agePresets' => $agePresets,
        'explanation' => \Illuminate\Support\Arr::only($explanation, ['interpretation', 'suggestion', 'relaxed', 'relaxed_message', 'hint', 'other_species']),
    ];
    $chipClass = 'focus-ring inline-flex min-h-11 items-center gap-1.5 rounded-full bg-brand-50 px-4 text-base font-semibold text-brand-800 ring-1 ring-brand-200 transition hover:bg-brand-100';
@endphp

@extends('layouts.public', ['page' => 'public/catalog', 'seo' => $seo, 'breadcrumbs' => $breadcrumbs, 'whatsappMessage' => $whatsappMessage])

@section('content')
    <div class="container-page flex flex-col gap-6 pt-4 sm:pt-6" x-data="speciesCatalog(@js($config))">
        <header class="flex flex-col gap-5">
            <div class="flex flex-col gap-1">
                <h1 class="text-3xl font-extrabold text-brand-900 sm:text-4xl">{{ $species->label() }} dijual</h1>
                <p class="text-lg text-ink-muted" aria-live="polite">
                    <span x-text="summary">{{ $total === 0 ? 'Tidak ada '.$noun.' yang cocok' : number_format($total, 0, ',', '.').' '.$noun.($narrowed ? ' ditemukan' : ' siap dilihat') }}</span>
                </p>
            </div>

            {{-- Toolbar: search · Saring · Siap qurban · Urutkan. A plain GET form without JS. --}}
            <form action="{{ $basePath }}" method="get" aria-label="Cari dan saring {{ $noun }}" @submit.prevent="apply()"
                class="flex flex-col gap-3 lg:flex-row lg:items-end">
                <x-form.search name="q" id="cari-{{ $species->urlPrefix() }}" :value="$query" label="Cari {{ $noun }}" size="lg" class="min-w-0 flex-1"
                    placeholder="Nama, Nomor Tag, atau Ras" x-model="q" @search="onSearch($event.detail)" />

                <div class="flex flex-wrap items-end gap-2 sm:flex-nowrap">
                    <x-ui.button variant="secondary" size="lg" icon="filter" class="shrink-0" @click="$dispatch('open-modal', 'saring-ternak')">
                        Saring
                        <span x-show="filterCount" x-cloak class="ml-1 grid size-6 place-items-center rounded-full bg-accent-400 text-sm text-brand-950" x-text="filterCount"></span>
                    </x-ui.button>
                    <button type="button" @click="toggleQurban()" :aria-pressed="(!!form.qurban).toString()" aria-pressed="{{ $filters->qurban ? 'true' : 'false' }}"
                        class="focus-ring inline-flex h-14 shrink-0 items-center gap-2 rounded-full border border-accent-300 bg-white px-5 font-semibold text-accent-800 transition hover:bg-accent-50 aria-pressed:border-accent-500 aria-pressed:bg-accent-100">
                        <x-ui.icon name="star" class="size-5" />Siap qurban
                    </button>
                    <div class="w-full min-w-0 sm:w-56">
                        <x-form.select name="sort" label="Urutkan" size="lg" :options="$sortOptions" :value="$filters->sort?->value ?? ''" x-model="form.sort" @change="apply()" />
                    </div>
                </div>
                <noscript><x-ui.button type="submit" size="lg" icon="search">Cari</x-ui.button></noscript>
            </form>

            {{-- What the words were understood as, typo help and hints --}}
            <div x-show="explanation.suggestion?.applied" @unless ($suggestion['applied'] ?? false) x-cloak @endunless>
                <x-ui.alert tone="info" icon="sparkles">
                    Menampilkan hasil untuk <strong x-text="'“' + (explanation.suggestion?.query ?? '') + '”'">“{{ $suggestion['query'] ?? '' }}”</strong>.
                    Tidak ada hasil untuk “<span x-text="appliedQ">{{ $query }}</span>”.
                </x-ui.alert>
            </div>

            <p x-show="showSuggestion" @unless ($suggestion && ! $suggestion['applied'] && mb_strtolower(trim($suggestion['query'])) !== mb_strtolower($query)) x-cloak @endunless class="text-lg text-ink-muted">
                Maksud Anda:
                <a href="{{ $suggestion ? \App\Support\CatalogUrl::species($species, $suggestion['query']) : $basePath }}" @click.prevent="useQuery(explanation.suggestion.query)"
                    class="focus-ring rounded font-bold text-brand-800 underline underline-offset-4 hover:text-brand-950" x-text="explanation.suggestion?.query">{{ $suggestion['query'] ?? '' }}</a>?
            </p>

            <div x-show="explanation.other_species" @unless ($otherSpecies) x-cloak @endunless>
                <x-ui.alert tone="info" icon="info">
                    Sepertinya Anda mencari <strong x-text="(explanation.other_species?.label ?? '').toLowerCase()">{{ strtolower($otherSpecies['label'] ?? '') }}</strong>.
                    <a :href="explanation.other_species?.url" href="{{ $otherSpecies['url'] ?? $basePath }}" class="focus-ring ml-1 rounded font-bold underline underline-offset-4">Lihat di halaman <span x-text="explanation.other_species?.label">{{ $otherSpecies['label'] ?? '' }}</span></a>
                </x-ui.alert>
            </div>

            <div x-show="explanation.hint" @unless ($explanation['hint']) x-cloak @endunless>
                <x-ui.alert tone="warn" icon="info">
                    <span x-text="explanation.hint">{{ $explanation['hint'] }}</span>
                    @if ($result->parsed->asksForSold)
                        <a href="{{ url('/terjual') }}" class="focus-ring ml-1 rounded font-bold underline underline-offset-4">Lihat yang sudah terjual</a>
                    @endif
                </x-ui.alert>
            </div>

            <div x-show="queryChips.length || filterChips.length || form.qurban" @if ($explanation['interpretation'] === [] && ! $filters->isFiltered()) x-cloak @endif class="flex flex-col gap-2">
                <p x-show="queryChips.length" @if ($explanation['interpretation'] === []) x-cloak @endif class="text-sm font-bold text-ink-muted">Yang kami pahami dari pencarian Anda:</p>
                <ul class="flex flex-wrap gap-2" aria-label="Arti pencarian dan filter aktif">
                    @foreach ($explanation['interpretation'] as $chip)
                        <li x-show="!dirty">
                            <a href="{{ \App\Support\CatalogUrl::species($species, $chip['remove_query'], $filters->toQuery()) }}" @click.prevent="useQuery(@js($chip['remove_query']))" class="{{ $chipClass }}">
                                <span>@if (! empty($chipPrefixes[$chip['key']])){{ $chipPrefixes[$chip['key']] }}: @endif{{ $chip['label'] }}</span>
                                <x-ui.icon name="x" class="size-4" /><span class="sr-only">Hapus “{{ $chip['label'] }}” dari pencarian</span>
                            </a>
                        </li>
                    @endforeach
                    <template x-for="chip in (dirty ? queryChips : [])" :key="chip.key">
                        <li>
                            <button type="button" @click="useQuery(chip.remove_query)" class="{{ $chipClass }}">
                                <span x-text="chip.label"></span><x-ui.icon name="x" class="size-4" /><span class="sr-only">Hapus dari pencarian</span>
                            </button>
                        </li>
                    </template>
                    <template x-for="chip in filterChips" :key="chip.key">
                        <li>
                            <button type="button" @click="removeFilter(chip.key)" class="{{ str_replace(['bg-brand-50', 'ring-brand-200'], ['bg-white', 'ring-brand-300'], $chipClass) }}">
                                <span x-text="chip.label"></span><x-ui.icon name="x" class="size-4" /><span class="sr-only">Hapus filter ini</span>
                            </button>
                        </li>
                    </template>
                    <li x-show="isNarrowed">
                        <button type="button" @click="reset()" class="focus-ring min-h-11 rounded-full px-3 font-semibold text-ink-muted underline underline-offset-4 hover:text-brand-900">Hapus semua</button>
                    </li>
                </ul>
            </div>
        </header>

        <section aria-labelledby="judul-hasil" :aria-busy="loading.toString()" class="flex flex-col gap-4">
            <h2 id="judul-hasil" x-show="total > 0 && !loading" @if ($total === 0) x-cloak @endif class="text-xl font-bold text-brand-900" x-text="heading">{{ $heading }}</h2>

            {{-- Loading a new list --}}
            <div x-show="loading" x-cloak class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <x-ui.skeleton variant="animal-card" :count="8" />
            </div>

            {{-- Error --}}
            <div x-show="error && !loading && !failedAppend" x-cloak role="alert">
                <x-ui.card>
                    <x-ui.empty-state title="Daftar {{ $noun }} gagal dimuat" illustration="broken-fence" compact>
                        <span x-text="error"></span>
                        <x-slot:actions><x-ui.button icon="refresh" @click="retry()">Coba lagi</x-ui.button></x-slot:actions>
                    </x-ui.empty-state>
                </x-ui.card>
            </div>

            {{-- Empty --}}
            <div x-show="total === 0 && !loading && !error" @if ($total > 0) x-cloak @endif>
                <x-ui.card>
                    <x-ui.empty-state :title="new \Illuminate\Support\HtmlString('<span x-text=\'emptyTitle\'>'.e($narrowed ? 'Belum ada '.$noun.' yang cocok' : 'Belum ada '.$noun.' yang tersedia').'</span>')" illustration="magnifier">
                        <span x-show="isNarrowed" @unless ($narrowed) x-cloak @endunless>Coba kata lain atau longgarkan filternya. Stok sering berganti — tanyakan langsung ke peternak.</span>
                        <span x-show="!isNarrowed" @if ($narrowed) x-cloak @endif>{{ $species->label() }} baru sedang kami siapkan. Tanyakan stok terbaru lewat WhatsApp.</span>
                        <x-slot:actions>
                            <x-ui.whatsapp-button :number="$whatsapp" :message="$whatsappMessage" label="Tanya stok ke peternak" />
                            <x-ui.button x-show="isNarrowed" variant="outline" icon="refresh" @click="reset()">Hapus pencarian & filter</x-ui.button>
                        </x-slot:actions>
                    </x-ui.empty-state>
                </x-ui.card>
            </div>

            <div x-show="!loading && !(error && !failedAppend) && total > 0" @if ($total === 0) x-cloak @endif class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($cards as $card)
                    <x-animal.card :animal="$card" :priority="$loop->first" x-show="showServerCards" />
                @endforeach
                <template x-for="animal in items" :key="animal.id"><x-animal.card-template /></template>
                <template x-if="appending">
                    <div class="contents"><x-ui.skeleton variant="animal-card" :count="4" :label="false" /></div>
                </template>
            </div>

            {{-- Relaxed results: offer the farmer's help right away --}}
            <div x-show="explanation.relaxed && total > 0 && !loading" @unless ($explanation['relaxed'] && $total > 0) x-cloak @endunless
                class="flex flex-col items-start gap-3 rounded-sheet bg-white p-5 ring-1 ring-brand-900/10 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-lg font-bold text-brand-900">Belum ada yang pas?</p>
                    <p class="text-ink-muted">Tanyakan stok ke peternak, kami bantu carikan.</p>
                </div>
                <x-ui.whatsapp-button :number="$whatsapp" :message="$whatsappMessage" label="Tanya stok ke peternak" />
            </div>

            <div x-show="error && failedAppend && !loading" x-cloak class="mt-2 flex flex-col items-center gap-3 text-center" role="alert">
                <p class="text-ink-muted" x-text="error"></p>
                <x-ui.button icon="refresh" variant="secondary" @click="retry()">Coba lagi</x-ui.button>
            </div>

            <div class="mt-4 flex flex-col items-center gap-2" x-show="hasMore && !loading && !error" @unless ($nextPageUrl) x-cloak @endunless>
                <a href="{{ $nextPageUrl ?? $basePath }}" @click.prevent="more()" :aria-disabled="appending.toString()"
                    class="focus-ring inline-flex min-h-14 items-center gap-2 rounded-control border-2 border-brand-800 bg-white px-8 text-lg font-bold text-brand-800 transition hover:bg-brand-50">
                    <x-ui.icon name="chevron-down" class="size-5" />
                    <span x-text="appending ? 'Memuat…' : 'Muat lagi'">Muat lagi</span>
                </a>
                <p class="text-sm text-ink-muted" aria-live="polite" x-text="shownText">Menampilkan {{ count($cards) }} dari {{ $total }} {{ $noun }}</p>
            </div>
            <div x-show="shownCount > 0 && !hasMore && !loading && !error && page > 1" x-cloak class="mt-4 flex flex-col items-center gap-3 text-center">
                <p class="text-ink-muted" x-text="shownText"></p>
                <x-ui.button variant="outline" icon="chevron-up" @click="window.scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })">Kembali ke atas</x-ui.button>
            </div>
        </section>

        {{-- Filter sheet --}}
        <x-ui.modal name="saring-ternak" title="Saring {{ $noun }}" description="Pilih yang Anda cari, lalu tekan Tampilkan." size="lg">
            <form id="form-saring" class="flex flex-col gap-6" @submit.prevent="apply(); $dispatch('close-modal', 'saring-ternak')">
                <x-form.combobox name="" label="Ras" placeholder="Semua ras. Ketik untuk mencari" :options="[]" x-model="form.breed" x-effect="options = breedChoices" />

                <x-form.segmented name="" label="Jenis kelamin" :options="$genderOptions" x-model="form.gender" />

                <x-form.segmented name="" label="Status" :options="$statusOptions" x-model="form.status" />

                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-2 font-bold text-brand-900">Kisaran harga</legend>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="(preset, index) in pricePresets" :key="index">
                            <button type="button" @click="togglePreset('price', preset)" :aria-pressed="isPreset('price', preset).toString()"
                                class="focus-ring tap rounded-full border border-line bg-white px-4 font-semibold aria-pressed:border-brand-800 aria-pressed:bg-brand-800 aria-pressed:text-white"
                                x-text="preset.label"></button>
                        </template>
                    </div>
                </fieldset>

                <fieldset class="flex flex-col gap-3">
                    <legend class="mb-1 font-bold text-brand-900">Berat badan</legend>
                    <div class="grid grid-cols-1 gap-3 min-[460px]:grid-cols-2">
                        <x-form.number-stepper name="" label="Paling ringan" unit="kg" :step="5" :decimals="0" :placeholder="$isCow ? 'contoh 250' : 'contoh 20'" optional x-model="form.weight_min" />
                        <x-form.number-stepper name="" label="Paling berat" unit="kg" :step="5" :decimals="0" :placeholder="$isCow ? 'contoh 450' : 'contoh 60'" optional x-model="form.weight_max" />
                    </div>
                </fieldset>

                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-2 font-bold text-brand-900">Umur</legend>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="(preset, index) in agePresets" :key="index">
                            <button type="button" @click="togglePreset('age', preset)" :aria-pressed="isPreset('age', preset).toString()"
                                class="focus-ring tap rounded-full border border-line bg-white px-4 font-semibold aria-pressed:border-brand-800 aria-pressed:bg-brand-800 aria-pressed:text-white"
                                x-text="preset.label"></button>
                        </template>
                    </div>
                </fieldset>

                <x-form.checkbox name="" label="Hanya yang siap qurban" description="{{ $isCow ? 'Sapi berumur 2 tahun ke atas' : 'Kambing berumur 1 tahun ke atas' }} atau yang ditandai peternak siap qurban." card x-model="form.qurban" />
            </form>
            <x-slot:footer>
                <x-ui.button variant="ghost" @click="resetFilters(); $dispatch('close-modal', 'saring-ternak')">Hapus filter</x-ui.button>
                <x-ui.button type="submit" form="form-saring" icon="check"><span x-text="previewText">Tampilkan hasil</span></x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>
@endsection
