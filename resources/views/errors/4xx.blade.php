@php
    $status = rescue(fn () => $exception->getStatusCode(), 400, false);
@endphp

@extends('errors.layout', ['code' => $status, 'title' => 'Permintaan tidak bisa diproses', 'illustration' => 'goat'])

@section('message')
    <p>Maaf, permintaan Anda tidak bisa kami proses. Periksa kembali alamat halaman atau coba lagi dari beranda.</p>
@endsection

@section('actions')
    <a href="{{ url('/') }}" class="err-btn err-btn-primary inline-flex min-h-12 items-center gap-2 rounded-control bg-brand-800 px-5 font-semibold text-white hover:bg-brand-700 focus-ring"><x-ui.icon name="home" class="size-5" /> Ke Beranda</a>
    <a href="{{ url('/katalog') }}" class="err-btn err-btn-secondary inline-flex min-h-12 items-center gap-2 rounded-control bg-white px-5 font-semibold text-brand-800 ring-1 ring-inset ring-brand-200 hover:bg-brand-50 focus-ring"><x-ui.icon name="cow" class="size-5" /> Lihat ternak</a>
@endsection
