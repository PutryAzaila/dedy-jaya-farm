@php
    $retryAfter = (int) rescue(fn () => $exception->getHeaders()['Retry-After'] ?? 0, 0, false);
    $minutes = $retryAfter > 0 ? max(1, (int) ceil($retryAfter / 60)) : null;
@endphp

@extends('errors.layout', ['code' => 503, 'title' => 'Sedang ada perawatan', 'illustration' => 'barn', 'selfContained' => true])

@section('message')
    <p>Website sedang kami rapikan supaya lebih nyaman dipakai. Silakan kembali lagi sebentar lagi.</p>
    @if ($minutes)
        <p class="mt-3 font-semibold text-brand-800">Perkiraan selesai sekitar {{ $minutes }} menit lagi.</p>
    @endif
@endsection

@section('actions')
    <button type="button" onclick="window.location.reload()" class="err-btn err-btn-primary inline-flex min-h-12 items-center gap-2 rounded-control bg-brand-800 px-5 font-semibold text-white hover:bg-brand-700 focus-ring"><x-ui.icon name="refresh" class="size-5" /> Muat ulang</button>
@endsection
