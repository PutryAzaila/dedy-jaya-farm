@extends('layouts.auth', [
    'title' => 'Masuk',
    'page' => 'auth/login',
    'heading' => 'Masuk pengelola',
    'subtitle' => 'Masukkan email dan kata sandi Anda untuk membuka catatan peternakan.',
    'illustration' => 'barn',
])

@section('content')
    @if (request('sandi') === 'baru')
        <x-ui.alert tone="success" class="mb-5">Kata sandi baru sudah disimpan. Silakan masuk dengan kata sandi baru.</x-ui.alert>
    @endif

    <form x-data="loginForm({ redirect: @js((string) request('redirect', '')) })" @submit.prevent="submit()" novalidate class="flex flex-col gap-5">
        <div x-show="formError" x-cloak x-transition>
            <x-ui.alert tone="danger"><span x-text="formError"></span></x-ui.alert>
        </div>

        <x-form.input name="email" type="email" label="Email" icon="mail"
            autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" placeholder="contoh: nama@email.com"
            x-model="form.email" x-ref="email" alpine-error="errors.email" />

        <x-form.password name="password" label="Kata sandi" autocomplete="current-password"
            x-model="form.password" alpine-error="errors.password" />

        <x-form.checkbox name="remember" label="Ingat saya" description="Tidak perlu masuk lagi di HP ini. Jangan dipakai di HP orang lain." x-model="form.remember" />

        <x-ui.button type="submit" size="lg" block icon="lock" loading-when="loading">
            <span x-text="loading ? 'Sedang masuk…' : 'Masuk'">Masuk</span>
        </x-ui.button>
    </form>
@endsection

@section('below')
    <p class="px-2 text-center text-ink-muted">Lupa kata sandi? Minta pemilik peternakan membuatkan kata sandi baru.</p>
@endsection
