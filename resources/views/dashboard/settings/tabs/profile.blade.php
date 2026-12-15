<form @submit.prevent="save('profil')" class="flex flex-col gap-5" novalidate>
    <x-card>
        <x-slot:header>Logo peternakan <span class="text-sm font-normal text-ink-soft">(boleh kosong)</span></x-slot:header>
        <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center">
            <div class="grid size-28 shrink-0 place-items-center overflow-hidden rounded-2xl bg-cream-100 ring-1 ring-line">
                <template x-if="logoPreview || values.profil?.logo_url">
                    <img :src="logoPreview || values.profil.logo_url" alt="Logo peternakan" class="size-full object-contain">
                </template>
                <template x-if="!logoPreview && !values.profil?.logo_url">
                    <x-icon name="image" class="size-10 text-ink-soft" />
                </template>
            </div>
            <div class="flex flex-col gap-2">
                <p class="text-sm text-ink-muted">Gambar JPG, PNG, atau WebP, paling besar 2 MB. Bentuk kotak paling bagus.</p>
                <div class="flex flex-wrap gap-2">
                    <label class="focus-within:shadow-[var(--shadow-focus)] relative inline-flex min-h-12 cursor-pointer items-center gap-2 rounded-control bg-white px-5 font-semibold text-brand-800 ring-1 ring-inset ring-brand-200 hover:bg-brand-50"
                        :class="uploadingLogo && 'pointer-events-none opacity-60'">
                        <x-icon name="camera" class="size-5" />
                        <span x-text="values.profil?.logo_url ? 'Ganti logo' : 'Pilih logo'"></span>
                        <input type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="uploadLogo($event)">
                    </label>
                    <x-button variant="ghost" icon="trash" x-show="values.profil?.logo_url" x-cloak @click="removeLogo()" loading-when="uploadingLogo">Hapus logo</x-button>
                </div>
                <p class="text-sm font-semibold text-danger-700" x-show="errors.logo" x-text="errors.logo" role="alert" x-cloak></p>
            </div>
        </div>
    </x-card>

    <x-card>
        <div class="flex flex-col gap-5">
            <x-form.input name="farm_name" id="set-farm-name" label="Nama peternakan" required maxlength="80" autocomplete="organization"
                x-model="forms.profil.farm_name" alpine-error="errors.profil?.farm_name" hint="Tampil di website, QR, dan pesan WhatsApp." />
            <x-form.input name="farm_tagline" id="set-farm-tagline" label="Slogan singkat" optional maxlength="150"
                x-model="forms.profil.farm_tagline" alpine-error="errors.profil?.farm_tagline" placeholder="Contoh: Sapi & kambing sehat dari Bogor" />
            <x-form.input name="about_title" id="set-about-title" label="Judul “Tentang kami”" optional maxlength="150"
                x-model="forms.profil.about_title" alpine-error="errors.profil?.about_title" />
            <x-form.textarea name="about_description" id="set-about-description" label="Cerita singkat peternakan" optional rows="5" maxlength="3000"
                x-model="forms.profil.about_description" alpine-error="errors.profil?.about_description"
                hint="Ceritakan sejak kapan beternak dan cara merawat ternak. Tampil di halaman depan." />
        </div>
    </x-card>

    @include('dashboard.settings._save-bar', ['group' => 'profil'])
</form>
