@extends('layouts.auth', [
    'title' => 'Langkah awal',
    'page' => 'setup/wizard',
    'heading' => 'Selamat datang!',
    'subtitle' => 'Siapkan peternakan Anda dalam 4 langkah singkat. Semua bisa diubah lagi nanti.',
    'illustration' => 'barn',
    'wide' => true,
])

@php
    $steps = [
        1 => ['label' => 'Peternakan', 'icon' => 'leaf'],
        2 => ['label' => 'Kontak', 'icon' => 'whatsapp'],
        3 => ['label' => 'Akun', 'icon' => 'user'],
        4 => ['label' => 'Periksa', 'icon' => 'check-circle'],
    ];
@endphp

@section('content')
    <div x-data="setupWizard({ defaults: @js($defaults) })" class="flex flex-col gap-6">
        {{-- Progress --}}
        <ol class="grid grid-cols-4 gap-2" aria-label="Langkah">
            @foreach ($steps as $number => $step)
                <li class="flex flex-col items-center gap-1.5 text-center"
                    :aria-current="step === {{ $number }} ? 'step' : null">
                    <span class="grid size-11 place-items-center rounded-full text-base font-bold ring-2 transition duration-300"
                        :class="step > {{ $number }} ? 'bg-brand-700 text-white ring-brand-700' : (step === {{ $number }} ? 'bg-accent-300 text-brand-950 ring-accent-400 motion-safe:scale-110' : 'bg-white text-ink-soft ring-cream-300')">
                        <span x-show="step <= {{ $number }}">{{ $number }}</span>
                        <x-ui.icon name="check" class="size-5" x-show="step > {{ $number }}" x-cloak />
                    </span>
                    <span class="text-xs leading-tight font-semibold sm:text-sm"
                        :class="step === {{ $number }} ? 'text-brand-900' : 'text-ink-soft'">{{ $step['label'] }}</span>
                </li>
            @endforeach
        </ol>

        <div x-show="!done">
            <form @submit.prevent="next()" novalidate class="flex flex-col gap-5">
                {{-- Step 1 --}}
                <section x-show="step === 1" x-transition:enter="transition duration-300 motion-reduce:transition-none" x-transition:enter-start="opacity-0 translate-x-4" class="flex flex-col gap-5" aria-labelledby="langkah-1">
                    <h2 id="langkah-1" class="text-xl">Profil peternakan</h2>
                    <x-form.input name="farm_name" label="Nama peternakan" required icon="leaf" placeholder="contoh: Dedy Jaya Farm"
                        hint="Tampil di website, QR, dan nota." x-model="form.farm_name" x-ref="farm_name" alpine-error="errors.farm_name" />
                    <x-form.input name="farm_tagline" label="Slogan singkat" optional placeholder="contoh: Sapi & kambing sehat, riwayatnya jelas"
                        x-model="form.farm_tagline" alpine-error="errors.farm_tagline" />
                </section>

                {{-- Step 2 --}}
                <section x-show="step === 2" x-cloak x-transition:enter="transition duration-300 motion-reduce:transition-none" x-transition:enter-start="opacity-0 translate-x-4" class="flex flex-col gap-5" aria-labelledby="langkah-2">
                    <h2 id="langkah-2" class="text-xl">Kontak & alamat</h2>
                    <x-form.input name="whatsapp" type="tel" label="Nomor WhatsApp" required icon="whatsapp" inputmode="tel" autocomplete="tel"
                        placeholder="0812 3456 7890" hint="Pembeli menghubungi Anda lewat nomor ini." x-model="form.whatsapp" x-ref="whatsapp" alpine-error="errors.whatsapp" />
                    <p class="-mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-base" x-show="form.whatsapp" x-cloak role="status">
                        <template x-if="whatsappCheck">
                            <span class="font-semibold text-success-700">Pembeli akan chat ke <span class="nums" x-text="whatsappCheck.label"></span></span>
                        </template>
                        <template x-if="!whatsappCheck"><span class="font-semibold text-warn-700">Nomor belum lengkap. Contoh: 0812 3456 7890</span></template>
                        <a x-show="whatsappTestUrl" :href="whatsappTestUrl" target="_blank" rel="noopener" class="focus-ring inline-flex min-h-11 items-center gap-1 rounded-lg font-semibold text-brand-700 underline-offset-4 hover:underline">
                            Coba kirim pesan <x-ui.icon name="external" class="size-4" />
                        </a>
                    </p>
                    <x-form.textarea name="address" label="Alamat kandang" optional rows="3" placeholder="contoh: Jl. Raya Desa No. 1, Boyolali"
                        x-model="form.address" alpine-error="errors.address" />
                    <x-form.input name="google_maps_url" type="url" label="Link Google Maps" optional icon="map-pin" inputmode="url"
                        placeholder="https://maps.app.goo.gl/…" hint="Buka Google Maps, tekan Bagikan, lalu salin link-nya ke sini."
                        x-model="form.google_maps_url" alpine-error="errors.google_maps_url" />
                </section>

                {{-- Step 3 --}}
                <section x-show="step === 3" x-cloak x-transition:enter="transition duration-300 motion-reduce:transition-none" x-transition:enter-start="opacity-0 translate-x-4" class="flex flex-col gap-5" aria-labelledby="langkah-3">
                    <h2 id="langkah-3" class="text-xl">Akun pemilik</h2>
                    <p class="-mt-3 text-ink-muted">Akun ini dipakai untuk masuk ke dashboard. Pemilik bisa mengatur semuanya.</p>
                    <x-form.input name="owner_name" label="Nama Anda" required icon="user" autocomplete="name" x-model="form.owner_name" x-ref="owner_name" alpine-error="errors.owner_name" />
                    <x-form.input name="owner_email" type="email" label="Email" required icon="mail" autocomplete="email" inputmode="email" autocapitalize="none"
                        hint="Dipakai untuk masuk ke dashboard." x-model="form.owner_email" alpine-error="errors.owner_email" />
                    <x-form.input name="owner_phone" type="tel" label="Nomor HP" optional icon="phone" inputmode="tel" autocomplete="tel"
                        x-model="form.owner_phone" alpine-error="errors.owner_phone" />
                    <x-form.password name="password" label="Kata sandi" required autocomplete="new-password" hint="Minimal 8 karakter."
                        x-model="form.password" alpine-error="errors.password" />
                    @include('partials.password-strength')
                    <x-form.password name="password_confirmation" label="Ulangi kata sandi" required autocomplete="new-password"
                        x-model="form.password_confirmation" alpine-error="errors.password_confirmation" />
                </section>

                {{-- Step 4: review --}}
                <section x-show="step === 4" x-cloak x-transition:enter="transition duration-300 motion-reduce:transition-none" x-transition:enter-start="opacity-0 translate-x-4" class="flex flex-col gap-4" aria-labelledby="langkah-4">
                    <h2 id="langkah-4" class="text-xl">Periksa sekali lagi</h2>
                    <p class="-mt-2 text-ink-muted">Jika sudah benar, tekan <strong>Simpan & mulai</strong>.</p>
                    <dl class="divide-y divide-line rounded-2xl bg-cream-50 px-4 ring-1 ring-line">
                        <template x-for="row in summary" :key="row.label">
                            <div class="flex flex-col gap-0.5 py-3 sm:flex-row sm:justify-between sm:gap-4">
                                <dt class="text-ink-muted" x-text="row.label"></dt>
                                <dd class="font-semibold break-words text-brand-900 sm:text-right" x-text="row.value"></dd>
                            </div>
                        </template>
                    </dl>
                    <button type="button" class="focus-ring w-fit rounded-lg font-semibold text-brand-700 underline-offset-4 hover:underline" @click="go(1)">Ubah data</button>
                </section>

                <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:justify-between">
                    <x-ui.button variant="ghost" icon="arrow-left" x-show="step > 1" x-cloak @click="back()">Kembali</x-ui.button>
                    <span x-show="step === 1" class="hidden sm:block"></span>
                    <x-ui.button type="submit" size="lg" class="sm:min-w-56" icon-right="arrow-right" loading-when="saving">
                        <span x-text="step === 4 ? (saving ? 'Menyimpan…' : 'Simpan & mulai') : 'Lanjut'">Lanjut</span>
                    </x-ui.button>
                </div>
            </form>
        </div>

        {{-- Done --}}
        <div x-show="done" x-cloak x-transition.opacity.duration.400ms class="flex flex-col items-center gap-4 py-4 text-center" role="status">
            <span class="grid size-20 place-items-center rounded-full bg-success-50 text-success-700 motion-safe:animate-pop">
                <x-ui.icon name="check-circle" class="size-10" />
            </span>
            <p class="text-2xl font-bold text-brand-900" x-text="doneMessage"></p>
            <p class="max-w-md text-ink-muted">Langkah berikutnya: tambahkan ternak pertama Anda, lalu cetak QR untuk dipasang di kandang.</p>
            <div class="flex w-full max-w-md flex-col gap-3 sm:flex-row sm:justify-center">
                <x-ui.button size="lg" icon="plus" block ::href="'/dashboard/ternak/baru'" href="/dashboard/ternak/baru">Tambah ternak pertama</x-ui.button>
                <x-ui.button size="lg" variant="secondary" block ::href="redirect" href="/dashboard">Buka dashboard</x-ui.button>
            </div>
        </div>
    </div>
@endsection
