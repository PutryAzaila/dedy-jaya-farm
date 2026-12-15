@php
    $status = rescue(fn () => $exception->getStatusCode(), 500, false);
@endphp

@extends('errors.layout', ['code' => $status, 'title' => 'Ada gangguan di sistem kami', 'illustration' => 'broken-fence', 'selfContained' => true])

@section('message')
    <p>Maaf, terjadi kesalahan di server. Ini bukan kesalahan Anda. Silakan coba lagi beberapa saat lagi.</p>
@endsection

@section('actions')
    <button type="button" onclick="window.location.reload()" class="err-btn err-btn-primary inline-flex min-h-12 items-center gap-2 rounded-control bg-brand-800 px-5 font-semibold text-white hover:bg-brand-700 focus-ring"><x-ui.icon name="refresh" class="size-5" /> Coba lagi</button>
    <a href="/" class="err-btn err-btn-secondary inline-flex min-h-12 items-center gap-2 rounded-control bg-white px-5 font-semibold text-brand-800 ring-1 ring-inset ring-brand-200 hover:bg-brand-50 focus-ring"><x-ui.icon name="home" class="size-5" /> Ke Beranda</a>
@endsection
