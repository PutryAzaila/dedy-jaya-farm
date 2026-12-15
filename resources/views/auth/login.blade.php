@extends('layouts.auth', [
    'title' => 'Masuk',
    'page' => 'auth/login',
    'heading' => 'Masuk pengelola',
    'subtitle' => 'Masukkan email dan kata sandi Anda untuk membuka catatan peternakan.',
    'illustration' => 'barn',
])

@section('content')
    @if (request('sandi') === 'baru')
        <x-alert tone="success" class="mb-5">Kata sandi baru sudah disimpan. Silakan masuk dengan kata sandi baru.</x-alert>
    @endif

    <form x-data="loginForm({ redirect: @js((string) request('redirect', '')) })" @submit.prevent="submit()" novalidate class="flex flex-col gap-5">
        <div x-show="formError" x-cloak x-transition>
            <x-alert tone="danger"><span x-text="formError"></span></x-alert>
        </div>

        <x-form.input name="email" type="email" label="Email" icon="mail" required
            autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" placeholder="contoh: nama@email.com"
            x-model="form.email" x-ref="email" alpine-error="errors.email" />

        <x-form.password name="password" label="Kata sandi" required autocomplete="current-password"
            x-model="form.password" alpine-error="errors.password" />

        <label for="remember" class="flex min-h-12 cursor-pointer items-center gap-3 rounded-control px-1 font-semibold text-brand-900">
            <input id="remember" type="checkbox" x-model="form.remember"
                class="size-6 rounded-md border-cream-300 text-brand-700 focus:ring-2 focus:ring-brand-600">
            <span class="flex flex-col">
                Ingat saya
                <span class="text-sm font-normal text-ink-muted">Tidak perlu masuk lagi di HP ini.</span>
            </span>
        </label>

        <x-button type="submit" size="lg" block icon="lock" loading-when="loading">
            <span x-text="loading ? 'Sedang masuk…' : 'Masuk'">Masuk</span>
        </x-button>
    </form>
@endsection

@section('below')
    <a href="{{ route('password.request') }}" class="focus-ring inline-flex min-h-12 items-center rounded-lg px-2 font-semibold text-brand-700 underline-offset-4 hover:underline">
        Lupa kata sandi?
    </a>
@endsection
