@extends('errors.layout', ['code' => 419, 'title' => 'Sesi sudah habis', 'illustration' => 'cow', 'hideWhatsapp' => true])

@section('message')
    <p>Halaman ini dibiarkan terbuka terlalu lama, jadi demi keamanan sesi Anda berakhir. Muat ulang halaman lalu coba lagi. Data yang belum tersimpan perlu diisi ulang.</p>
@endsection

@section('actions')
    <button type="button" onclick="if (document.referrer) { window.location.href = document.referrer } else { window.location.reload() }" class="err-btn err-btn-primary inline-flex min-h-12 items-center gap-2 rounded-control bg-brand-800 px-5 font-semibold text-white hover:bg-brand-700 focus-ring">
        <x-ui.icon name="refresh" class="size-5" /> Muat ulang halaman
    </button>
    <a href="{{ url('/') }}" class="err-btn err-btn-primary inline-flex min-h-12 items-center gap-2 rounded-control bg-brand-800 px-5 font-semibold text-white hover:bg-brand-700 focus-ring"><x-ui.icon name="home" class="size-5" /> Ke Beranda</a>
@endsection
