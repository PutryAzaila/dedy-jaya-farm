@extends('errors.layout', ['code' => 403, 'title' => 'Anda tidak punya akses', 'illustration' => 'broken-fence'])

@php
    $isGuest = rescue(fn () => ! auth()->check(), true, false);
    $reason = rescue(fn () => $exception->getMessage(), '', false);
@endphp

@section('message')
    @if ($reason && $reason !== 'This action is unauthorized.' && $reason !== 'Forbidden')
        <p>{{ $reason }}</p>
    @else
        <p>Maaf, halaman ini tidak bisa dibuka dengan akun Anda. Minta pemilik peternakan untuk menambahkan izin bila memang diperlukan.</p>
    @endif
@endsection

@section('actions')
    @if ($isGuest)
        <a href="{{ url('/dashboard/masuk') }}" class="err-btn err-btn-primary inline-flex min-h-12 items-center gap-2 rounded-control bg-brand-800 px-5 font-semibold text-white hover:bg-brand-700 focus-ring"><x-ui.icon name="lock" class="size-5" /> Masuk Pengelola</a>
    @else
        <a href="{{ url('/dashboard') }}" class="err-btn err-btn-primary inline-flex min-h-12 items-center gap-2 rounded-control bg-brand-800 px-5 font-semibold text-white hover:bg-brand-700 focus-ring"><x-ui.icon name="home" class="size-5" /> Ke Beranda Pengelola</a>
    @endif
    <a href="{{ url('/katalog') }}" class="err-btn err-btn-secondary inline-flex min-h-12 items-center gap-2 rounded-control bg-white px-5 font-semibold text-brand-800 ring-1 ring-inset ring-brand-200 hover:bg-brand-50 focus-ring"><x-ui.icon name="cow" class="size-5" /> Lihat ternak</a>
@endsection
