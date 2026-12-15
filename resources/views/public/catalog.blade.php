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

            <nav aria-label="Pilih jenis ternak" class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
                @foreach ($tabs as $tab)
                    <a href="{{ $tab['url'] }}" @if ($tab['active']) aria-current="page" @endif
                        class="focus-ring tap inline-flex shrink-0 items-center gap-2 rounded-full border border-brand-900/10 bg-white px-5 font-semibold text-brand-900 transition hover:bg-brand-50 aria-[current=page]:border-brand-800 aria-[current=page]:bg-brand-800 aria-[current=page]:text-white">
                        <x-icon :name="$tab['icon']" class="size-5" />{{ $tab['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="flex flex-wrap items-center gap-2">
                <x-button variant="secondary" icon="filter" @click="$dispatch('open-modal', 'saring-ternak')">
                    Saring <span x-show="activeCount" x-cloak class="ml-1 grid size-6 place-items-center rounded-full bg-accent-400 text-sm text-brand-950" x-text="activeCount"></span>
                </x-button>
                <button type="button" @click="toggleQurban()" :aria-pressed="(!!form.qurban).toString()"
                    class="focus-ring tap inline-flex items-center gap-2 rounded-full border border-accent-300 bg-white px-4 font-semibold text-accent-800 transition hover:bg-accent-50 aria-pressed:border-accent-500 aria-pressed:bg-accent-100">
                    <x-icon name="star" class="size-5" />Siap qurban
                </button>
                <label class="ml-auto flex items-center gap-2 text-sm font-semibold text-ink-muted">
                    <span>Urutkan</span>
                    <select x-model="form.sort" @change="apply()" class="focus-ring h-12 rounded-control border border-line bg-white px-3 text-base font-semibold text-ink">
                        @foreach ($sorts as $sort)
                            <option value="{{ $sort['value'] === 'terbaru' ? '' : $sort['value'] }}" @selected($filters->sort->value === $sort['value'])>{{ $sort['label'] }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <ul x-show="chips.length" x-cloak class="flex flex-wrap gap-2" aria-label="Filter aktif">
                <template x-for="chip in chips" :key="chip.key">
                    <li>
                        <button type="button" @click="removeChip(chip.key)"
                            class="focus-ring inline-flex min-h-10 items-center gap-1.5 rounded-full bg-brand-50 px-3 text-sm font-semibold text-brand-800 ring-1 ring-brand-200 hover:bg-brand-100">
                            <span x-text="chip.label"></span><x-icon name="x" class="size-4" /><span class="sr-only">Hapus filter ini</span>
                        </button>
                    </li>
                </template>
                <li><button type="button" @click="reset()" class="focus-ring min-h-10 rounded-full px-3 text-sm font-semibold text-ink-muted underline underline-offset-4 hover:text-brand-900">Hapus semua</button></li>
            </ul>
        </header>

        <section aria-label="Daftar {{ $what }}" :aria-busy="loading.toString()">
            {{-- Loading a new filtered list --}}
            <div x-show="loading && !appending" x-cloak class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <x-skeleton variant="animal-card" :count="8" />
            </div>

            {{-- Error --}}
            <div x-show="error && !loading && !failedAppend" x-cloak role="alert">
                <x-card>
                    <x-empty-state title="Daftar ternak gagal dimuat" illustration="broken-fence" compact>
                        <span x-text="error"></span>
                        <x-slot:actions><x-button icon="refresh" @click="retry()">Coba lagi</x-button></x-slot:actions>
                    </x-empty-state>
                </x-card>
            </div>

            {{-- Empty --}}
            <div x-show="total === 0 && !loading && !error" @if ($results->total() > 0) x-cloak @endif>
                <x-card>
                    @if ($filters->isFiltered() || (! $species && $filters->species))
                        <x-empty-state title="Tidak ada {{ $what }} yang cocok" illustration="magnifier">
                            Coba longgarkan filternya, misalnya hapus batas harga atau berat.
                            <x-slot:actions><x-button icon="refresh" @click="reset()">Hapus semua filter</x-button></x-slot:actions>
                        </x-empty-state>
                    @else
                        <x-empty-state title="Belum ada {{ $what }} yang tersedia" illustration="barn">
                            <span x-show="!activeCount">Ternak baru sedang kami siapkan. Tanyakan stok terbaru lewat WhatsApp.</span>
                            <span x-show="activeCount" x-cloak>Tidak ada yang cocok dengan filter ini. Coba longgarkan filternya.</span>
                            <x-slot:actions>
                                <x-button x-show="activeCount" x-cloak icon="refresh" @click="reset()">Hapus semua filter</x-button>
                                <x-button x-show="!activeCount" variant="outline" href="{{ url('/terjual') }}" icon="tag">Lihat yang sudah terjual</x-button>
                            </x-slot:actions>
                        </x-empty-state>
                    @endif
                </x-card>
            </div>

            <div x-show="!(loading && !appending) && !(error && !failedAppend)" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($cards as $card)
                    <x-animal-card :animal="$card" :priority="$loop->first" x-show="showServerCards" />
                @endforeach
                <template x-for="animal in items" :key="animal.id"><x-animal-card-template /></template>
                <template x-if="appending">
                    <div class="contents"><x-skeleton variant="animal-card" :count="4" :label="false" /></div>
                </template>
            </div>

            <div x-show="error && failedAppend && !loading" x-cloak class="mt-6 flex flex-col items-center gap-3 text-center" role="alert">
                <p class="text-ink-muted" x-text="error"></p>
                <x-button icon="refresh" variant="secondary" @click="retry()">Coba lagi</x-button>
            </div>

            <div class="mt-8 flex flex-col items-center gap-2" x-show="hasMore && !error" @if (! $results->hasMorePages()) x-cloak @endif>
                <a href="{{ $results->nextPageUrl() }}" @click.prevent="more()" :aria-disabled="loading.toString()"
                    class="focus-ring inline-flex min-h-14 items-center gap-2 rounded-control border-2 border-brand-800 bg-white px-8 text-lg font-bold text-brand-800 transition hover:bg-brand-50">
                    <x-icon name="chevron-down" class="size-5" />
                    <span x-text="appending ? 'Memuat…' : 'Muat lagi'">Muat lagi</span>
                </a>
                <p class="text-sm text-ink-soft" x-text="shownText"></p>
            </div>
        </section>

        {{-- Filter sheet --}}
        <x-modal name="saring-ternak" title="Saring {{ $what }}" description="Pilih yang Anda cari, lalu tekan Tampilkan." size="lg">
            <form id="form-saring" class="flex flex-col gap-6" @submit.prevent="apply(); $dispatch('close-modal', 'saring-ternak')">
                @unless ($species)
                    <fieldset class="flex flex-col gap-2">
                        <legend class="mb-2 font-bold text-brand-900">Jenis ternak</legend>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach (['' => 'Semua', 'cow' => 'Sapi', 'goat' => 'Kambing'] as $value => $label)
                                <label class="focus-within:shadow-focus tap flex cursor-pointer items-center justify-center rounded-control border border-line bg-white font-semibold has-checked:border-brand-800 has-checked:bg-brand-800 has-checked:text-white">
                                    <input type="radio" class="sr-only" name="species" value="{{ $value }}" x-model="form.species" @change="form.breed = ''">{{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endunless

                <label class="flex flex-col gap-1.5">
                    <span class="font-bold text-brand-900">Ras</span>
                    <select x-model="form.breed" class="focus-ring h-12 rounded-control border border-line bg-white px-3 text-base">
                        <option value="">Semua ras</option>
                        <template x-for="breed in breedOptions" :key="breed.species + breed.slug">
                            <option :value="breed.slug" :selected="breed.slug === form.breed" x-text="breed.name + (breed.count ? ' (' + breed.count + ')' : '')"></option>
                        </template>
                    </select>
                </label>

                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-2 font-bold text-brand-900">Jenis kelamin</legend>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach (array_merge([['value' => '', 'label' => 'Semua']], $genders) as $gender)
                            <label class="focus-within:shadow-focus tap flex cursor-pointer items-center justify-center rounded-control border border-line bg-white font-semibold has-checked:border-brand-800 has-checked:bg-brand-800 has-checked:text-white">
                                <input type="radio" class="sr-only" name="gender" value="{{ $gender['value'] }}" x-model="form.gender">{{ $gender['label'] }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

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

                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-2 font-bold text-brand-900">Berat badan (kg)</legend>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex flex-col gap-1 text-sm font-semibold text-ink-muted">Paling ringan
                            <input type="number" inputmode="decimal" min="0" step="1" x-model="form.weight_min" placeholder="contoh 20" class="focus-ring h-12 rounded-control border border-line bg-white px-3 text-base text-ink">
                        </label>
                        <label class="flex flex-col gap-1 text-sm font-semibold text-ink-muted">Paling berat
                            <input type="number" inputmode="decimal" min="0" step="1" x-model="form.weight_max" placeholder="contoh 400" class="focus-ring h-12 rounded-control border border-line bg-white px-3 text-base text-ink">
                        </label>
                    </div>
                </fieldset>

                <label class="flex min-h-12 cursor-pointer items-center justify-between gap-4 rounded-control bg-accent-50 px-4 py-3 ring-1 ring-accent-200">
                    <span class="flex items-center gap-2 font-bold text-accent-800"><x-icon name="star" class="size-5" />Hanya yang siap qurban</span>
                    <input type="checkbox" x-model="form.qurban" class="size-6 accent-brand-800">
                </label>
            </form>
            <x-slot:footer>
                <div class="grid grid-cols-[auto_1fr] gap-3">
                    <x-button variant="ghost" @click="reset(); $dispatch('close-modal', 'saring-ternak')">Hapus</x-button>
                    <x-button type="submit" form="form-saring" icon="check" block>Tampilkan hasil</x-button>
                </div>
            </x-slot:footer>
        </x-modal>
    </div>
@endsection
