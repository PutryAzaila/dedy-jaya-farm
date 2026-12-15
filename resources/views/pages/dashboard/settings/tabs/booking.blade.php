<form @submit.prevent="save('booking')" class="flex flex-col" novalidate>
    <x-settings.section title="Booking dari website" description="Atur apakah pembeli bisa mengajukan booking sendiri lewat halaman ternak.">
        <div class="flex flex-col gap-4">
            <x-form.toggle name="booking_requests_enabled" id="set-booking-enabled" label="Terima permintaan booking dari website"
                description="Pembeli bisa mengisi formulir “Ajukan booking” di halaman ternak. Anda tetap yang memutuskan terima atau tolak."
                x-model="forms.booking.booking_requests_enabled" />
            <x-ui.alert tone="info">
                <span x-show="forms.booking.booking_requests_enabled">Permintaan baru muncul di Beranda dan menu Booking & Penjualan. Tombol WhatsApp tetap tampil.</span>
                <span x-show="!forms.booking.booking_requests_enabled">Saat mati, pembeli hanya bisa menghubungi Anda lewat WhatsApp.</span>
            </x-ui.alert>
            <a x-show="values.booking?.pending_requests_count > 0" x-cloak href="{{ url('/dashboard/penjualan#permintaan') }}"
                class="focus-ring inline-flex min-h-11 w-fit items-center gap-1 rounded-xl font-semibold text-brand-700 hover:text-brand-900">
                <span x-text="`${values.booking?.pending_requests_count} permintaan menunggu jawaban`"></span><x-ui.icon name="chevron-right" class="size-4" />
            </a>
        </div>
    </x-settings.section>

    @include('pages.dashboard.settings.partials.save-bar', ['group' => 'booking'])
</form>
