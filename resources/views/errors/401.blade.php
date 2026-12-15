@extends('errors.layout', ['code' => 401, 'title' => 'Silakan masuk dulu', 'illustration' => 'barn'])

@section('message')
    <p>Halaman ini khusus untuk pengelola peternakan. Masuk dengan akun Anda untuk melanjutkan.</p>
@endsection

@section('actions')
    <a href="{{ url('/dashboard/masuk') }}" class="err-btn err-btn-primary inline-flex min-h-12 items-center gap-2 rounded-control bg-brand-800 px-5 font-semibold text-white hover:bg-brand-700 focus-ring"><x-ui.icon name="lock" class="size-5" /> Masuk Pengelola</a>
    <a href="{{ url('/katalog') }}" class="err-btn err-btn-secondary inline-flex min-h-12 items-center gap-2 rounded-control bg-white px-5 font-semibold text-brand-800 ring-1 ring-inset ring-brand-200 hover:bg-brand-50 focus-ring"><x-ui.icon name="cow" class="size-5" /> Lihat ternak</a>
@endsection
