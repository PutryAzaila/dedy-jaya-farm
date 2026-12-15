{{--
    /q/{code} for a tag that is not (visibly) attached to an animal yet. Friendly, noindex.
    Variables: $code, $farmName, $whatsapp (62… or null)
--}}
@extends('layouts.public', [
    'seo' => [
        'title' => 'Tag sedang disiapkan · '.$farmName,
        'description' => 'Label QR '.$code.' belum terhubung ke ternak. Hubungi '.$farmName.' untuk info ternak yang tersedia.',
        'robots' => 'noindex, follow',
    ],
    'page' => null,
    'whatsappMessage' => 'Halo, saya memindai QR '.$code.' tapi datanya belum muncul. Boleh minta info ternaknya?',
    'hideWhatsappFab' => true,
])

@section('content')
    <section class="container-page flex flex-col items-center py-12 text-center sm:py-20">
        <div class="motion-safe:animate-fade-up">
            <x-ui.illustration name="barn" class="mx-auto w-44 sm:w-56" />
        </div>

        <p class="mt-6 inline-flex items-center gap-2 rounded-full bg-accent-100 px-4 py-1.5 font-mono text-lg font-bold tracking-wider text-accent-900 motion-safe:animate-fade-up">
            <x-ui.icon name="qr" class="size-5" /> {{ $code }}
        </p>

        <h1 class="mt-4 text-3xl font-extrabold text-brand-900 sm:text-4xl motion-safe:animate-fade-up">Tag sedang disiapkan</h1>

        <p class="mt-3 max-w-lg text-lg text-ink-muted motion-safe:animate-fade-up">
            Label QR ini belum dihubungkan ke ternak. Biasanya karena ternaknya baru datang atau labelnya baru dicetak.
            Tanyakan langsung kepada kami, kami bantu carikan informasinya.
        </p>

        <div class="mt-8 flex w-full max-w-md flex-col gap-3 motion-safe:animate-fade-up">
            <x-ui.whatsapp-button :number="$whatsapp" size="lg" block
                label="Tanya lewat WhatsApp"
                :message="'Halo '.$farmName.', saya memindai QR '.$code.' tapi datanya belum muncul. Boleh minta info ternaknya?'" />
            <div class="grid grid-cols-1 gap-3 min-[400px]:grid-cols-2">
                <x-ui.button variant="secondary" size="lg" block icon="cow" :href="url('/sapi')">Lihat sapi</x-ui.button>
                <x-ui.button variant="secondary" size="lg" block icon="goat" :href="url('/kambing')">Lihat kambing</x-ui.button>
            </div>
            <x-ui.button variant="ghost" block icon="home" :href="url('/')">Ke beranda</x-ui.button>
        </div>
    </section>
@endsection
