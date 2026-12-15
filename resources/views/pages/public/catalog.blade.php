{{--
    Public catalog: /katalog (all), /sapi, /kambing.
    Data: $species (?Species), $filters (CatalogFilters), $results (paginator), $cards (card arrays), $breeds, $sorts, $genders, $seo.
    First page is server-rendered; filters and "Muat lagi" use GET /api/v1/public/animals (resources/js/pages/public/catalog.js).
--}}
@php
    $speciesLabel = $species?->label();
    $headingSpecies = $species ?? $filters->species;
    $what = $species ? strtolower($speciesLabel) : 'ternak';
    $basePath = $species ? '/'.$species->urlPrefix() : '/katalog';
    $breadcrumbs = [['label' => 'Beranda', 'url' => url('/')], ['label' => $speciesLabel ?? 'Katalog']];
    $tabs = [
        ['label' => 'Semua', 'url' => url('/katalog'), 'active' => $species === null, 'icon' => 'grid'],
        ['label' => 'Sapi', 'url' => url('/sapi'), 'active' => $species?->value === 'cow', 'icon' => 'cow'],
        ['label' => 'Kambing', 'url' => url('/kambing'), 'active' => $species?->value === 'goat', 'icon' => 'goat'],
    ];
    $pricePresets = [
        ['label' => 'Di bawah 5 juta', 'min' => null, 'max' => 5000000],
        ['label' => '5 – 15 juta', 'min' => 5000000, 'max' => 15000000],
        ['label' => '15 – 25 juta', 'min' => 15000000, 'max' => 25000000],
        ['label' => '25 – 40 juta', 'min' => 25000000, 'max' => 40000000],
        ['label' => 'Di atas 40 juta', 'min' => 40000000, 'max' => null],
    ];
    $sortOptions = collect($sorts)->mapWithKeys(fn ($sort) => [($sort['value'] === 'terbaru' ? '' : $sort['value']) => $sort['label']])->all();
    $genderOptions = collect(array_merge([['value' => '', 'label' => 'Semua']], $genders))->mapWithKeys(fn ($gender) => [$gender['value'] => $gender['label']])->all();
    $config = [
        'species' => $species?->value,
        'basePath' => url($basePath),
        'filters' => (object) ($species ? array_diff_key($filters->toQuery(), ['species' => true]) : $filters->toQuery()),
        'page' => $results->currentPage(),
        'lastPage' => $results->lastPage(),
        'total' => $results->total(),
        'breeds' => $breeds,
        'pricePresets' => $pricePresets,
        'ssrCount' => count($cards),
        'noun' => $what,
    ];
@endphp

@extends('layouts.public', ['page' => 'public/catalog', 'seo' => $seo, 'breadcrumbs' => $breadcrumbs])

@section('content')
    <div class="container-page flex flex-col gap-6 pt-4 sm:pt-6" x-data="publicCatalog(@js($config))">
        <header class="flex flex-col gap-4">
            <div class="flex flex-col gap-1">
                <h1 class="text-3xl font-extrabold text-brand-900 sm:text-4xl">{{ $headingSpecies ? $headingSpecies->label().' dijual' : 'Katalog sapi & kambing' }}</h1>
                <p class="text-lg text-ink-muted" aria-live="polite">
                    <span x-text="summary">{{ $results->total() }} {{ $what }} siap dilihat</span>
                </p>
            </div>

            <x-form.search action="{{ route('search') }}" id="cari-katalog" label="Cari ternak" size="lg" class="max-w-2xl" placeholder="Contoh: sapi limosin 25 juta"
                hint="Tulis jenis, ras, atau harga yang Anda cari, lalu tekan Cari.">
                <x-slot:button><x-ui.button type="submit" size="lg" icon="search" class="shrink-0"><span class="max-sm:sr-only">Cari</span></x-ui.button></x-slot:button>
            </x-form.search>

            <x-ui.scroll-row as="nav" label="Pilih jenis ternak" class="gap-2">
                @foreach ($tabs as $tab)
                    <a href="{{ $tab['url'] }}" @if ($tab['active']) aria-current="page" @endif
                        class="focus-ring tap inline-flex shrink-0 items-center gap-2 rounded-full border border-brand-900/10 bg-white px-5 font-semibold text-brand-900 transition hover:bg-brand-50 aria-[current=page]:border-brand-800 aria-[current=page]:bg-brand-800 aria-[current=page]:text-white">
                        <x-ui.icon :name="$tab['icon']" class="size-5" />{{ $tab['label'] }}
                    </a>
                @endforeach
            </x-ui.scroll-row>

            <div class="flex flex-wrap items-end gap-2">
                <x-ui.button variant="secondary" icon="filter" @click="$dispatch('open-modal', 'saring-ternak')">
                    Saring <span x-show="activeCount" x-cloak class="ml-1 grid size-6 place-items-center rounded-full bg-accent-400 text-sm text-brand-950" x-text="activeCount"></span>
                </x-ui.button>
                <button type="button" @click="toggleQurban()" :aria-pressed="(!!form.qurban).toString()"
                    class="focus-ring tap inline-flex items-center gap-2 rounded-full border border-accent-300 bg-white px-4 font-semibold text-accent-800 transition hover:bg-accent-50 aria-pressed:border-accent-500 aria-pressed:bg-accent-100">
                    <x-ui.icon name="star" class="size-5" />Siap qurban
                </button>
                <div class="ml-auto w-full min-w-0 sm:w-60">
                    <x-form.select name="" label="Urutkan" :options="$sortOptions" :value="$filters->sort->value === 'terbaru' ? '' : $filters->sort->value" x-model="form.sort" @change="apply()" />
                </div>
            </div>

            <ul x-show="chips.length" x-cloak class="flex flex-wrap gap-2" aria-label="Filter aktif">
                <template x-for="chip in chips" :key="chip.key">
                    <li>
                        <button type="button" @click="removeChip(chip.key)"
                            class="focus-ring inline-flex min-h-10 items-center gap-1.5 rounded-full bg-brand-50 px-3 text-sm font-semibold text-brand-800 ring-1 ring-brand-200 hover:bg-brand-100">
                            <span x-text="chip.label"></span><x-ui.icon name="x" class="size-4" /><span class="sr-only">Hapus filter ini</span>
                        </button>
                    </li>
                </template>
                <li><button type="button" @click="reset()" class="focus-ring min-h-10 rounded-full px-3 text-sm font-semibold text-ink-muted underline underline-offset-4 hover:text-brand-900">Hapus semua</button></li>
            </ul>
        </header>

        <section aria-label="Daftar {{ $what }}" :aria-busy="loading.toString()">
            {{-- Loading a new filtered list --}}
            <div x-show="loading && !appending" x-cloak class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <x-ui.skeleton variant="animal-card" :count="8" />
            </div>

            {{-- Error --}}
            <div x-show="error && !loading && !failedAppend" x-cloak role="alert">
                <x-ui.card>
                    <x-ui.empty-state title="Daftar ternak gagal dimuat" illustration="broken-fence" compact>
                        <span x-text="error"></span>
                        <x-slot:actions><x-ui.button icon="refresh" @click="retry()">Coba lagi</x-ui.button></x-slot:actions>
                    </x-ui.empty-state>
                </x-ui.card>
            </div>

            {{-- Empty --}}
            <div x-show="total === 0 && !loading && !error" @if ($results->total() > 0) x-cloak @endif>
                <x-ui.card>
                    @if ($filters->isFiltered() || (! $species && $filters->species))
                        <x-ui.empty-state title="Tidak ada {{ $what }} yang cocok" illustration="magnifier">
                            Coba longgarkan filternya, misalnya hapus batas harga atau berat.
                            <x-slot:actions><x-ui.button icon="refresh" @click="reset()">Hapus semua filter</x-ui.button></x-slot:actions>
                        </x-ui.empty-state>
                    @else
                        <x-ui.empty-state title="Belum ada {{ $what }} yang tersedia" illustration="barn">
                            <span x-show="!activeCount">Ternak baru sedang kami siapkan. Tanyakan stok terbaru lewat WhatsApp.</span>
                            <span x-show="activeCount" x-cloak>Tidak ada yang cocok dengan filter ini. Coba longgarkan filternya.</span>
                            <x-slot:actions>
                                <x-ui.button x-show="activeCount" x-cloak icon="refresh" @click="reset()">Hapus semua filter</x-ui.button>
                                <x-ui.button x-show="!activeCount" variant="outline" href="{{ url('/terjual') }}" icon="tag">Lihat yang sudah terjual</x-ui.button>
                            </x-slot:actions>
                        </x-ui.empty-state>
                    @endif
                </x-ui.card>
            </div>

            <div x-show="!(loading && !appending) && !(error && !failedAppend)" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($cards as $card)
                    <x-animal.card :animal="$card" :priority="$loop->first" x-show="showServerCards" />
                @endforeach
                <template x-for="animal in items" :key="animal.id"><x-animal.card-template /></template>
                <template x-if="appending">
                    <div class="contents"><x-ui.skeleton variant="animal-card" :count="4" :label="false" /></div>
                </template>
            </div>

            <div x-show="error && failedAppend && !loading" x-cloak class="mt-6 flex flex-col items-center gap-3 text-center" role="alert">
                <p class="text-ink-muted" x-text="error"></p>
                <x-ui.button icon="refresh" variant="secondary" @click="retry()">Coba lagi</x-ui.button>
            </div>

            <div class="mt-8 flex flex-col items-center gap-2" x-show="hasMore && !error" @if (! $results->hasMorePages()) x-cloak @endif>
                <a href="{{ $results->nextPageUrl() }}" @click.prevent="more()" :aria-disabled="loading.toString()"
                    class="focus-ring inline-flex min-h-14 items-center gap-2 rounded-control border-2 border-brand-800 bg-white px-8 text-lg font-bold text-brand-800 transition hover:bg-brand-50">
                    <x-ui.icon name="chevron-down" class="size-5" />
                    <span x-text="appending ? 'Memuat…' : 'Muat lagi'">Muat lagi</span>
                </a>
                <p class="text-sm text-ink-muted" x-text="shownText"></p>
            </div>
            <div x-show="items.length > 0 && !hasMore && !loading && !error" x-cloak class="mt-8 flex flex-col items-center gap-3 text-center">
                <p class="text-ink-muted" x-text="shownText"></p>
                <x-ui.button variant="outline" icon="chevron-up" @click="window.scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })">Kembali ke atas</x-ui.button>
            </div>
        </section>

        {{-- Filter sheet --}}
        <x-ui.modal name="saring-ternak" title="Saring {{ $what }}" description="Pilih yang Anda cari, lalu tekan Tampilkan." size="lg">
            <form id="form-saring" class="flex flex-col gap-6" @submit.prevent="apply(); $dispatch('close-modal', 'saring-ternak')">
                @unless ($species)
                    <x-form.segmented name="" label="Jenis ternak" :options="['' => 'Semua', 'cow' => 'Sapi', 'goat' => 'Kambing']" x-model="form.species" @change="form.breed = ''" />
                @endunless

                <x-form.combobox name="" label="Ras" placeholder="Semua ras. Ketik untuk mencari" :options="[]"
                    x-model="form.breed" x-effect="options = breedChoices" />

                <x-form.segmented name="" label="Jenis kelamin" :options="$genderOptions" x-model="form.gender" />

                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-2 font-bold text-brand-900">Kisaran harga</legend>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="(preset, index) in pricePresets" :key="index">
                            <button type="button" @click="togglePrice(preset)" :aria-pressed="isPrice(preset).toString()"
                                class="focus-ring tap rounded-full border border-line bg-white px-4 font-semibold aria-pressed:border-brand-800 aria-pressed:bg-brand-800 aria-pressed:text-white"
                                x-text="preset.label"></button>
                        </template>
                    </div>
                </fieldset>

                <fieldset class="flex flex-col gap-3">
                    <legend class="mb-1 font-bold text-brand-900">Berat badan</legend>
                    <div class="grid grid-cols-1 gap-3 min-[460px]:grid-cols-2">
                        <x-form.number-stepper name="" label="Paling ringan" unit="kg" :step="5" :decimals="0" placeholder="contoh 20" optional x-model="form.weight_min" />
                        <x-form.number-stepper name="" label="Paling berat" unit="kg" :step="5" :decimals="0" placeholder="contoh 400" optional x-model="form.weight_max" />
                    </div>
                </fieldset>

                <x-form.checkbox name="" label="Hanya yang siap qurban" description="Ternak yang memenuhi syarat untuk hewan qurban." card x-model="form.qurban" />
            </form>
            <x-slot:footer>
                <div class="grid grid-cols-1 gap-3 min-[420px]:grid-cols-[auto_1fr]">
                    <x-ui.button variant="ghost" @click="reset(); $dispatch('close-modal', 'saring-ternak')">Hapus semua</x-ui.button>
                    <x-ui.button type="submit" form="form-saring" icon="check" block><span x-text="previewText">Tampilkan hasil</span></x-ui.button>
                </div>
            </x-slot:footer>
        </x-ui.modal>
    </div>
@endsection
