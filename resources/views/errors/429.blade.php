@php
    $retryAfter = (int) rescue(fn () => $exception->getHeaders()['Retry-After'] ?? 0, 0, false);
@endphp

@extends('errors.layout', ['code' => 429, 'title' => 'Terlalu banyak permintaan', 'illustration' => 'goat'])

@section('message')
    <p>Anda melakukan terlalu banyak percobaan dalam waktu singkat. Tunggu sebentar lalu coba lagi.</p>
    @if ($retryAfter > 0)
        <p class="mt-3 font-semibold text-brand-800">
            Coba lagi dalam
            <span class="nums" id="retry-seconds">{{ $retryAfter }}</span> detik.
        </p>
        <script>
            (function () {
                var left = {{ $retryAfter }}, el = document.getElementById('retry-seconds');
                var timer = setInterval(function () { left--; if (el) el.textContent = Math.max(left, 0); if (left <= 0) clearInterval(timer); }, 1000);
            })();
        </script>
    @endif
@endsection

@section('actions')
    <a href="{{ url('/') }}" class="err-btn err-btn-primary inline-flex min-h-12 items-center gap-2 rounded-control bg-brand-800 px-5 font-semibold text-white hover:bg-brand-700 focus-ring"><x-ui.icon name="home" class="size-5" /> Ke Beranda</a>
@endsection
