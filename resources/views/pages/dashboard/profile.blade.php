@extends('layouts.dashboard', [
    'title' => 'Profil & kata sandi',
    'page' => 'dashboard/profile',
    'back' => url('/dashboard'),
    'breadcrumbs' => [['label' => 'Beranda', 'url' => url('/dashboard')], ['label' => 'Profil & kata sandi']],
])

@section('content')
    @php($canUpdateProfile = auth()->user()->can('dashboard:profile:update'))
    <div class="flex flex-col gap-6">
        <x-layout.page-header title="Profil & kata sandi" subtitle="Data diri Anda dan kata sandi untuk masuk." />

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2 lg:items-start">
            {{-- Profile --}}
            <x-ui.card x-data="profileForm" x-reveal>
                <x-slot:header><span class="flex items-center gap-2"><x-ui.icon name="user" class="size-5" /> Data diri</span></x-slot:header>

                <div x-show="loading" aria-busy="true" class="flex flex-col gap-5">
                    <x-ui.skeleton variant="lines" :lines="2" />
                    <div class="skeleton h-12 w-full rounded-control" aria-hidden="true"></div>
                    <div class="skeleton h-12 w-full rounded-control" aria-hidden="true"></div>
                    <div class="skeleton h-12 w-full rounded-control" aria-hidden="true"></div>
                </div>

                <div x-show="loadError" x-cloak>
                    <x-ui.empty-state compact title="Data gagal dimuat" illustration="broken-fence">
                        Periksa sinyal internet lalu coba lagi.
                        <x-slot:actions><x-ui.button icon="refresh" @click="load()">Coba lagi</x-ui.button></x-slot:actions>
                    </x-ui.empty-state>
                </div>

                <form x-show="!loading && !loadError" x-cloak @submit.prevent="save()" novalidate class="flex flex-col gap-5">
                    <fieldset class="contents" @disabled(! $canUpdateProfile)>
                        <div class="flex items-center gap-3 rounded-2xl bg-cream-50 p-3 ring-1 ring-line">
                            <span class="grid size-12 shrink-0 place-items-center rounded-full bg-accent-300 text-lg font-bold text-brand-950" x-text="initials"></span>
                            <div class="flex min-w-0 flex-col">
                                <span class="font-semibold text-brand-900">Peran: <span x-text="roleNames"></span></span>
                                <span class="text-sm text-ink-muted" x-show="me?.last_login_at" x-text="'Terakhir masuk ' + $fmt.timeAgo(me?.last_login_at)"></span>
                            </div>
                        </div>
                        <x-form.input name="name" label="Nama" required icon="user" autocomplete="name" x-model="form.name" alpine-error="errors.name" />
                        <x-form.input name="email" type="email" label="Email" required icon="mail" autocomplete="email" inputmode="email" autocapitalize="none"
                            hint="Dipakai untuk masuk ke dashboard." x-model="form.email" alpine-error="errors.email" />
                        <div x-show="emailChanged" x-cloak>
                            <x-form.password name="current_password" id="profile-current-password" label="Kata sandi sekarang" required autocomplete="current-password"
                                hint="Untuk keamanan, ganti email perlu kata sandi Anda." x-model="form.current_password" alpine-error="errors.current_password" />
                        </div>
                        <x-form.input name="phone" type="tel" label="Nomor HP" optional icon="phone" inputmode="tel" autocomplete="tel"
                            x-model="form.phone" alpine-error="errors.phone" />
                        <x-ui.button type="submit" block icon="check" loading-when="saving">
                            <span x-text="saving ? 'Menyimpan…' : 'Simpan data diri'">Simpan data diri</span>
                        </x-ui.button>
                    </fieldset>
                </form>
            </x-ui.card>

            {{-- Password --}}
            @if ($canUpdateProfile)
                <x-ui.card x-data="passwordForm" x-reveal>
                    <x-slot:header><span class="flex items-center gap-2"><x-ui.icon name="lock" class="size-5" /> Ganti kata sandi</span></x-slot:header>
                    <form @submit.prevent="save()" novalidate class="flex flex-col gap-5">
                        <x-form.password name="current_password" label="Kata sandi sekarang" required autocomplete="current-password"
                            x-model="form.current_password" alpine-error="errors.current_password" />
                        <x-form.password name="new_password" id="new_password" label="Kata sandi baru" required autocomplete="new-password"
                            hint="Minimal 8 karakter." x-model="form.password" alpine-error="errors.password" />
                        <x-form.password name="new_password_confirmation" id="new_password_confirmation" label="Ulangi kata sandi baru" required autocomplete="new-password"
                            x-model="form.password_confirmation" alpine-error="errors.password_confirmation" />
                        <x-ui.button type="submit" block icon="lock" loading-when="saving">
                            <span x-text="saving ? 'Menyimpan…' : 'Ganti kata sandi'">Ganti kata sandi</span>
                        </x-ui.button>
                        <p class="text-sm text-ink-muted">Lupa kata sandi sekarang? Minta pemilik peternakan membuatkan kata sandi baru.</p>
                    </form>
                </x-ui.card>
            @endif
        </div>
    </div>
@endsection
