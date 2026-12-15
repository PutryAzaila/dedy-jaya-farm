<form @submit.prevent="savePublicUrl()" class="flex flex-col gap-5" novalidate>
    <x-alert tone="warn" title="Hati-hati, ini memengaruhi QR yang sudah dicetak">
        Setiap QR di kandang berisi alamat website ini. Jika alamat diganti, QR lama akan membuka alamat yang baru.
        Pastikan alamat baru sudah benar-benar bisa dibuka sebelum menyimpan.
    </x-alert>

    <x-card>
        <div class="flex flex-col gap-5">
            <x-form.input name="public_url" id="set-public-url" type="url" inputmode="url" label="Alamat website" required icon="external"
                placeholder="https://dedyjayafarm.com" autocomplete="url" x-model="forms['alamat-web-qr'].public_url"
                alpine-error="errors['alamat-web-qr']?.public_url ?? errors['alamat-web-qr']?.confirm_change"
                hint="Tulis alamat saja, tanpa /halaman di belakangnya." />

            <div class="flex flex-col gap-2 rounded-2xl bg-cream-50 p-4 ring-1 ring-line">
                <p class="text-sm font-semibold text-ink-muted">Contoh isi QR dengan alamat ini</p>
                <p class="nums font-mono text-lg font-bold break-all text-brand-900" x-text="previewQrUrl"></p>
                <p class="text-sm text-ink-muted" x-show="values['alamat-web-qr']?.qr_tags_count > 0"
                    x-text="`Saat ini ada ${values['alamat-web-qr']?.qr_tags_count} QR yang sudah dibuat.`"></p>
                <div class="flex flex-wrap gap-2 pt-1">
                    <x-button size="sm" variant="secondary" icon="qr" x-bind:href="values['alamat-web-qr']?.sample_qr_url" href="#" target="_blank" rel="noopener">Tes QR</x-button>
                    <x-button size="sm" variant="ghost" icon="share" @click="$clipboard(values['alamat-web-qr']?.sample_qr_url ?? '')">Salin alamat QR</x-button>
                </div>
                <p class="text-xs text-ink-soft">Tombol “Tes QR” membuka alamat yang sudah tersimpan.</p>
            </div>
        </div>
    </x-card>

    @include('dashboard.settings._save-bar', ['group' => 'alamat-web-qr'])
</form>
