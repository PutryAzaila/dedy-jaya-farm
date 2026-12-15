@extends('errors.layout', ['code' => 402, 'title' => 'Perlu pembayaran', 'illustration' => 'empty-box'])

@section('message')
    <p>Fitur ini belum bisa digunakan. Hubungi kami bila Anda butuh bantuan.</p>
@endsection

@section('actions')
    <a href="{{ url('/') }}" class="err-btn err-btn-primary inline-flex min-h-12 items-center gap-2 rounded-control bg-brand-800 px-5 font-semibold text-white hover:bg-brand-700 focus-ring"><x-ui.icon name="home" class="size-5" /> Ke Beranda</a>
@endsection
