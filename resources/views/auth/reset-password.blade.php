@extends('layouts.auth', [
    'title' => 'Buat kata sandi baru',
    'page' => 'auth/reset-password',
    'heading' => 'Buat kata sandi baru',
    'subtitle' => 'Pilih kata sandi yang mudah Anda ingat tapi sulit ditebak orang lain.',
    'illustration' => 'goat',
])

@section('content')
    <form x-data="resetPasswordForm({ token: @js($token), email: @js($email) })" @submit.prevent="submit()" novalidate class="flex flex-col gap-5">
        <div x-show="formError" x-cloak x-transition>
            <x-alert tone="danger">
                <span x-text="formError"></span>
                <x-slot:actions>
                    <x-button size="sm" variant="secondary" href="{{ route('password.request') }}">Minta tautan baru</x-button>
                </x-slot:actions>
            </x-alert>
        </div>

        <x-form.input name="email" type="email" label="Email akun" icon="mail" :value="$email"
            autocomplete="username" inputmode="email" autocapitalize="none" x-model="form.email" alpine-error="errors.email" />

        <x-form.password name="password" label="Kata sandi baru" required autocomplete="new-password"
            hint="Minimal 8 karakter. Boleh campuran huruf dan angka." x-model="form.password" alpine-error="errors.password" />
        @include('auth._password-strength')

        <x-form.password name="password_confirmation" label="Ulangi kata sandi baru" required autocomplete="new-password"
            x-model="form.password_confirmation" alpine-error="errors.password_confirmation" />

        <x-button type="submit" size="lg" block icon="check" loading-when="loading">
            <span x-text="loading ? 'Menyimpan…' : 'Simpan kata sandi baru'">Simpan kata sandi baru</span>
        </x-button>
    </form>
@endsection

@section('below')
    <a href="{{ route('login') }}" class="focus-ring inline-flex min-h-12 items-center gap-1.5 rounded-lg px-2 font-semibold text-brand-700 hover:underline">
        <x-icon name="arrow-left" class="size-5" /> Kembali ke halaman masuk
    </a>
@endsection
