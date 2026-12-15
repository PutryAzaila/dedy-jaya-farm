{{--
    Sold gallery (/terjual). Data: $results (paginator of sold animals), $cards, $seo.
    "Muat lagi" uses GET /api/v1/public/animals?status=sold (resources/js/pages/public/sold.js).
--}}
@php
    $config = [
        'basePath' => url('/terjual'),
        'filters' => (object) ['status' => 'sold'],
        'page' => $results->currentPage(),
        'lastPage' => $results->lastPage(),
        'total' => $results->total(),
        'breeds' => [],
        'pricePresets' => [],
        'noun' => 'ternak sudah terjual',
        'ssrCount' => count($cards),
    ];
@endphp

@extends('layouts.public', [
    'page' => 'public/sold',
    'seo' => $seo,
    'breadcrumbs' => [['label' => 'Beranda', 'url' => url('/')], ['label' => 'Sudah terjual']],
])

@section('content')
    <div class="container-page flex flex-col gap-6 pt-4 sm:pt-6" x-data="publicCatalog(@js($config))">
        <header class="flex max-w-2xl flex-col gap-2">
            <h1 class="text-3xl font-extrabold text-brand-900 sm:text-4xl">Sudah terjual</h1>
            <p class="text-lg text-ink-muted">
                @if ($results->total() > 0)
                    <strong class="text-brand-900">{{ number_format($results->total(), 0, ',', '.') }} ternak</strong> sudah sampai ke pembeli.
                @else
                    Sapi dan kambing yang sudah sampai ke pembeli.
                @endif
                Riwayat berat dan kesehatannya tetap bisa Anda lihat sebagai bukti perawatan kami.
            </p>
            <div class="pt-1"><x-ui.button variant="primary" icon="grid" href="{{ url('/katalog') }}">Lihat yang masih tersedia</x-ui.button></div>
        </header>

        <section aria-label="Daftar ternak terjual" :aria-busy="loading.toString()">
            @if (count($cards))
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($cards as $card)
                        <x-animal.card :animal="$card" :priority="$loop->first" />
                    @endforeach
                    <template x-for="animal in items" :key="animal.id"><x-animal.card-template /></template>
                    <template x-if="appending">
                        <div class="contents"><x-ui.skeleton variant="animal-card" :count="4" :label="false" /></div>
                    </template>
                </div>

                <div x-show="error && !loading" x-cloak class="mt-6 flex flex-col items-center gap-3 text-center" role="alert">
                    <p class="text-ink-muted" x-text="error"></p>
                    <x-ui.button icon="refresh" variant="secondary" @click="retry()">Coba lagi</x-ui.button>
                </div>

                <div class="mt-8 flex flex-col items-center gap-2" x-show="hasMore && !error" @if (! $results->hasMorePages()) x-cloak @endif>
                    <a href="{{ $results->nextPageUrl() }}" @click.prevent="more()"
                        class="focus-ring inline-flex min-h-14 items-center gap-2 rounded-control border-2 border-brand-800 bg-white px-8 text-lg font-bold text-brand-800 transition hover:bg-brand-50">
                        <x-ui.icon name="chevron-down" class="size-5" /><span x-text="appending ? 'Memuat…' : 'Muat lagi'">Muat lagi</span>
                    </a>
                    <p class="text-sm text-ink-muted" x-text="shownText"></p>
                </div>
            @else
                <x-ui.card>
                    <x-ui.empty-state title="Belum ada ternak yang terjual" illustration="barn">
                        Galeri ini akan terisi setelah ternak pertama sampai ke pembeli. Sementara itu, lihat ternak yang masih tersedia.
                        <x-slot:actions><x-ui.button href="{{ url('/katalog') }}" icon="grid">Lihat ternak tersedia</x-ui.button></x-slot:actions>
                    </x-ui.empty-state>
                </x-ui.card>
            @endif
        </section>
    </div>
@endsection
