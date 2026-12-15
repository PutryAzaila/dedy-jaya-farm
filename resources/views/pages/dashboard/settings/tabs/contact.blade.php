<form @submit.prevent="save('kontak')" class="flex flex-col" novalidate>
    <x-settings.section title="WhatsApp" description="Semua tombol “Tanya via WhatsApp” di website memakai nomor ini.">
        <x-form.input name="whatsapp" id="set-whatsapp" type="tel" inputmode="tel" label="Nomor WhatsApp" required icon="whatsapp" autocomplete="tel"
            placeholder="0812-3456-7890" x-model="forms.kontak.whatsapp" alpine-error="errors.kontak?.whatsapp">
            <a x-show="values.kontak?.whatsapp_link" x-cloak :href="values.kontak?.whatsapp_link" target="_blank" rel="noopener"
                class="focus-ring inline-flex min-h-11 w-fit items-center gap-1.5 rounded-lg text-sm font-semibold text-brand-700 hover:text-brand-900">
                <x-ui.icon name="external" class="size-4" /> Tes buka WhatsApp
            </a>
        </x-form.input>
    </x-settings.section>

    <x-settings.section title="Lokasi" description="Pembeli melihat alamat dan peta ini di halaman kontak dan bagian bawah website.">
        <div class="flex flex-col gap-5">
            <x-form.textarea name="address" id="set-address" label="Alamat peternakan" required rows="3" maxlength="255"
                x-model="forms.kontak.address" alpine-error="errors.kontak?.address" placeholder="Jalan, desa, kecamatan, kabupaten" />
            <x-form.input name="google_maps_url" id="set-maps" type="url" inputmode="url" label="Tautan Google Maps" optional icon="map-pin"
                x-model="forms.kontak.google_maps_url" alpine-error="errors.kontak?.google_maps_url"
                placeholder="https://maps.app.goo.gl/…" hint="Buka Google Maps → cari lokasi kandang → Bagikan → Salin link." />
            <x-form.input name="opening_hours" id="set-hours" label="Jam buka" optional icon="clock"
                x-model="forms.kontak.opening_hours" alpine-error="errors.kontak?.opening_hours" placeholder="Setiap hari 07.00–17.00" />
        </div>
    </x-settings.section>

    <x-settings.section title="Kontak lain" description="Boleh dikosongkan. Yang diisi akan tampil di halaman kontak.">
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-form.input name="contact_phone" id="set-phone" type="tel" inputmode="tel" label="Nomor telepon" optional icon="phone"
                x-model="forms.kontak.contact_phone" alpine-error="errors.kontak?.contact_phone" />
            <x-form.input name="contact_email" id="set-email" type="email" inputmode="email" label="Email" optional icon="mail"
                x-model="forms.kontak.contact_email" alpine-error="errors.kontak?.contact_email" />
            <div class="sm:col-span-2">
                <x-form.input name="instagram_url" id="set-instagram" type="url" inputmode="url" label="Tautan Instagram" optional icon="instagram"
                    x-model="forms.kontak.instagram_url" alpine-error="errors.kontak?.instagram_url" placeholder="https://instagram.com/namaakun" />
            </div>
        </div>
    </x-settings.section>

    @include('pages.dashboard.settings.partials.save-bar', ['group' => 'kontak'])
</form>
