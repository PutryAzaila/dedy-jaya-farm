@php
    $isQr = rescue(fn () => request()->is('q/*'), false, false);
    $isDashboard = rescue(fn () => request()->is('dashboard', 'dashboard/*'), false, false);
@endphp

@extends('errors.layout', [
    'code' => 404,
    'title' => $isQr ? 'QR tidak dikenali' : 'Halaman tidak ditemukan',
    'illustration' => $isQr ? 'goat' : 'magnifier',
])

@section('message')
    @if ($isQr)
        <p>Kode QR ini tidak terdaftar di peternakan kami. Mungkin labelnya rusak atau salah cetak. Coba cari ternaknya di bawah, atau tanyakan kepada kami.</p>
    @else
        <p>Halaman yang Anda cari tidak ada atau sudah dipindahkan. Ternak yang sudah tidak dijual juga bisa hilang dari daftar.</p>
    @endif
@endsection

@section('extra')
    @unless ($isDashboard)
        <form action="{{ url('/cari') }}" method="get" role="search" class="err-search mx-auto mt-6 flex max-w-md flex-col gap-2 sm:flex-row">
            <label for="cari-404" class="sr-only">Cari ternak</label>
            <input id="cari-404" type="search" name="q" placeholder="Contoh: sapi limosin 400 kg" autocomplete="off"
                class="err-input min-h-12 w-full min-w-0 flex-1 sm:w-auto [&::-webkit-search-cancel-button]:hidden rounded-control border-0 bg-white px-4 text-base shadow-sm ring-1 ring-inset ring-cream-300 focus:ring-2 focus:ring-brand-600 focus:outline-none">
            <button type="submit" class="err-btn err-btn-primary inline-flex min-h-12 shrink-0 items-center justify-center gap-2 rounded-control bg-brand-800 px-5 font-semibold text-white hover:bg-brand-700 focus-ring"><x-ui.icon name="search" class="size-5" /> Cari</button>
        </form>
    @endunless
@endsection

@section('actions')
    @if ($isDashboard)
        <a href="{{ url('/dashboard') }}" class="err-btn err-btn-primary inline-flex min-h-12 w-full items-center justify-center gap-2 sm:w-auto rounded-control bg-brand-800 px-5 font-semibold text-white hover:bg-brand-700 focus-ring"><x-ui.icon name="home" class="size-5" /> Ke Beranda Pengelola</a>
    @else
        <a href="{{ url('/') }}" class="err-btn err-btn-primary inline-flex min-h-12 w-full items-center justify-center gap-2 sm:w-auto rounded-control bg-brand-800 px-5 font-semibold text-white hover:bg-brand-700 focus-ring"><x-ui.icon name="home" class="size-5" /> Ke Beranda</a>
        <a href="{{ url('/katalog') }}" class="err-btn err-btn-secondary inline-flex min-h-12 w-full items-center justify-center gap-2 sm:w-auto rounded-control bg-white px-5 font-semibold text-brand-800 ring-1 ring-inset ring-brand-200 hover:bg-brand-50 focus-ring"><x-ui.icon name="cow" class="size-5" /> Lihat ternak</a>
    @endif
@endsection
