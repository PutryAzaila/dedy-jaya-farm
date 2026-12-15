@extends('layouts.auth', [
    'title' => 'Lupa kata sandi',
    'page' => 'auth/forgot-password',
    'heading' => 'Lupa kata sandi?',
    'subtitle' => 'Tidak apa-apa. Tulis email akun Anda, kami kirim tautan untuk membuat kata sandi baru.',
    'illustration' => 'cow',
])

@section('content')
    <div x-data="forgotPasswordForm">
        <form x-show="!sent" @submit.prevent="submit()" novalidate class="flex flex-col gap-5">
            <x-form.input name="email" type="email" label="Email akun" icon="mail" required
                autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" placeholder="contoh: nama@email.com"
                x-model="form.email" alpine-error="errors.email" />

            <x-button type="submit" size="lg" block icon="mail" loading-when="loading">
                <span x-text="loading ? 'Mengirim…' : 'Kirim tautan'">Kirim tautan</span>
            </x-button>
        </form>

        <div x-show="sent" x-cloak x-transition.opacity.duration.300ms class="flex flex-col items-center gap-4 text-center" role="status">
            <span class="grid size-16 place-items-center rounded-full bg-success-50 text-success-700 motion-safe:animate-pop">
                <x-icon name="mail" class="size-8" />
            </span>
            <p class="text-lg font-bold text-brand-900">Cek email Anda</p>
            <p class="text-ink-muted" x-text="message"></p>
            <p class="text-sm text-ink-muted">Tidak ada email masuk? Tunggu 1–2 menit, lalu cek folder spam. Jika tetap tidak ada, minta pemilik peternakan mengganti kata sandi Anda.</p>
            <x-button variant="secondary" block @click="sent = false">Kirim ulang</x-button>
        </div>
    </div>
@endsection

@section('below')
    <a href="{{ route('login') }}" class="focus-ring inline-flex min-h-12 items-center gap-1.5 rounded-lg px-2 font-semibold text-brand-700 hover:underline">
        <x-icon name="arrow-left" class="size-5" /> Kembali ke halaman masuk
    </a>
@endsection
