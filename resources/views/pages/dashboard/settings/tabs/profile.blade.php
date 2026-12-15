<form @submit.prevent="save('profil')" class="flex flex-col" novalidate>
    <x-settings.section title="Logo" description="Tampil di bagian atas dan bawah website, di dasbor, sebagai ikon tab browser, dan sebagai gambar saat tautan dibagikan. Boleh dikosongkan.">
        <div :class="uploadingLogo && 'pointer-events-none opacity-60'" class="max-w-xs">
            <x-form.file name="logo" id="set-logo" label="Logo" accept="image/png,image/jpeg,image/webp" :max-mb="15" cta="Pilih logo"
                hint="Gambar JPG, PNG, atau WebP. Bentuk kotak paling bagus. Logo langsung tersimpan setelah dipilih."
                x-effect="if (!hasFiles) existing = values.profil?.logo_url ?? null"
                @files-change="onLogoChange($event.detail)" />
            <p class="mt-2 text-sm font-semibold text-danger-700" x-show="errors.logo" x-text="errors.logo" role="alert" x-cloak></p>
        </div>
    </x-settings.section>

    <x-settings.section title="Nama dan slogan" description="Nama peternakan tampil di website, QR, dan pesan WhatsApp.">
        <div class="flex flex-col gap-5">
            <x-form.input name="farm_name" id="set-farm-name" label="Nama peternakan" required maxlength="80" autocomplete="organization"
                x-model="forms.profil.farm_name" alpine-error="errors.profil?.farm_name" />
            <x-form.input name="farm_tagline" id="set-farm-tagline" label="Slogan singkat" optional maxlength="150"
                x-model="forms.profil.farm_tagline" alpine-error="errors.profil?.farm_tagline" placeholder="Contoh: Sapi & kambing sehat dari Bogor" />
        </div>
    </x-settings.section>

    <x-settings.section title="Tentang kami" description="Cerita singkat yang tampil di halaman depan. Ceritakan sejak kapan beternak dan cara merawat ternak.">
        <div class="flex flex-col gap-5">
            <x-form.input name="about_title" id="set-about-title" label="Judul “Tentang kami”" optional maxlength="150"
                x-model="forms.profil.about_title" alpine-error="errors.profil?.about_title" />
            <x-form.textarea name="about_description" id="set-about-description" label="Cerita singkat peternakan" optional rows="5" maxlength="3000"
                x-model="forms.profil.about_description" alpine-error="errors.profil?.about_description" />
        </div>
    </x-settings.section>

    @include('pages.dashboard.settings.partials.save-bar', ['group' => 'profil'])
</form>
