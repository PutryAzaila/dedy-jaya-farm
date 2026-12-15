<form @submit.prevent="save('profil')" class="flex flex-col gap-5" novalidate>
    <x-ui.card>
        <x-slot:header>Logo peternakan <span class="text-sm font-normal text-ink-soft">(boleh kosong)</span></x-slot:header>
        <div :class="uploadingLogo && 'pointer-events-none opacity-60'" class="max-w-xs">
            <x-form.file name="logo" id="set-logo" label="Logo" accept="image/png,image/jpeg,image/webp" :max-mb="15" cta="Pilih logo"
                hint="Gambar JPG, PNG, atau WebP. Bentuk kotak paling bagus."
                x-effect="if (!hasFiles) existing = values.profil?.logo_url ?? null"
                @files-change="onLogoChange($event.detail)" />
            <p class="mt-2 text-sm font-semibold text-danger-700" x-show="errors.logo" x-text="errors.logo" role="alert" x-cloak></p>
        </div>
    </x-ui.card>

    <x-ui.card>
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
    </x-ui.card>

    @include('pages.dashboard.settings.partials.save-bar', ['group' => 'profil'])
</form>
