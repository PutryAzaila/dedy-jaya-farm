<form @submit.prevent="savePublicUrl()" class="flex flex-col gap-2" novalidate>
    <x-ui.alert tone="warn" title="Hati-hati, ini memengaruhi QR yang sudah dicetak">
        Setiap QR di kandang berisi alamat website ini. Jika alamat diganti, QR lama akan membuka alamat yang baru.
        Pastikan alamat baru sudah benar-benar bisa dibuka sebelum menyimpan.
    </x-ui.alert>

    <x-settings.section title="Alamat website" description="Alamat ini dipakai di semua QR dan tautan yang dibagikan. Tulis alamat saja, tanpa /halaman di belakangnya.">
        <div class="flex flex-col gap-5">
            <x-form.input name="public_url" id="set-public-url" type="url" inputmode="url" label="Alamat website" required icon="external"
                placeholder="https://dedyjayafarm.com" autocomplete="url" x-model="forms['alamat-web-qr'].public_url"
                alpine-error="errors['alamat-web-qr']?.public_url ?? errors['alamat-web-qr']?.confirm_change"
                hint="Contoh: https://dedyjayafarm.com" />

            <div x-show="publicUrlChanged" x-cloak x-transition class="flex flex-col gap-3 rounded-2xl bg-warn-50 p-4 ring-1 ring-warn-200">
                <p class="font-semibold text-warn-800">Alamat diganti. Untuk memastikan tidak salah ketik, tulis ulang alamat barunya.</p>
                <x-form.input name="public_url_again" id="set-public-url-again" type="url" inputmode="url" label="Tulis ulang alamat baru" autocomplete="off"
                    x-model="publicUrlRetype" alpine-error="publicUrlRetypeError" />
            </div>

            <div class="flex flex-col gap-2 rounded-2xl bg-cream-50 p-4 ring-1 ring-line">
                <p class="text-sm font-semibold text-ink-muted">Contoh isi QR dengan alamat ini</p>
                <p class="nums font-mono text-lg font-bold break-all text-brand-900" x-text="previewQrUrl"></p>
                <p class="text-sm text-ink-muted" x-show="values['alamat-web-qr']?.qr_tags_count > 0"
                    x-text="`Saat ini ada ${values['alamat-web-qr']?.qr_tags_count} QR yang sudah dibuat.`"></p>
                <div class="flex flex-wrap gap-2 pt-1">
                    <x-ui.button size="sm" variant="secondary" icon="qr" x-bind:href="values['alamat-web-qr']?.sample_qr_url" href="#" target="_blank" rel="noopener">Tes QR</x-ui.button>
                    <x-ui.button size="sm" variant="ghost" icon="share" @click="$clipboard(values['alamat-web-qr']?.sample_qr_url ?? '')">Salin alamat QR</x-ui.button>
                </div>
                <p class="text-sm text-ink-muted">Tombol “Tes QR” membuka alamat yang sudah tersimpan.</p>
            </div>
        </div>
    </x-settings.section>

    @include('pages.dashboard.settings.partials.save-bar', ['group' => 'alamat-web-qr'])
</form>
