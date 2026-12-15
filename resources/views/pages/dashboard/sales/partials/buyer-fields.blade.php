{{-- Buyer lookup (earlier buyers) + name / WhatsApp / address fields bound to salesActions.form. --}}
<div class="flex flex-col gap-4">
    <x-form.combobox name="" id="sales-buyer-lookup" label="Pembeli lama? Cari di sini" optional url="sales/buyers" label-key="name" description-key="whatsapp_display"
        placeholder="Ketik nama atau nomor WhatsApp" icon="search" hint="Pilih supaya data di bawah terisi otomatis. Pembeli baru: langsung isi di bawah."
        @change="pickBuyer($event.detail.option)" />
    <x-form.input name="buyer_name" label="Nama pembeli" autocomplete="name" placeholder="Contoh: Pak Slamet"
        x-model="form.buyer_name" alpine-error="errors.buyer_name" />
    <x-form.input name="buyer_whatsapp" label="Nomor WhatsApp pembeli" type="tel" icon="whatsapp" inputmode="tel"
        autocomplete="tel" placeholder="0812 3456 7890" hint="Dipakai untuk mengirim tanda terima. Awali dengan 08 atau 62."
        x-model="form.buyer_whatsapp" alpine-error="errors.buyer_whatsapp" />
    <x-form.textarea name="buyer_address" label="Kota / alamat pembeli" optional rows="2" placeholder="Contoh: Kediri"
        x-model="form.buyer_address" alpine-error="errors.buyer_address" />
</div>
