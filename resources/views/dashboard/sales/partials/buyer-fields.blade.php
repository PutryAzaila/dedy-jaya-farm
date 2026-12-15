{{-- Buyer name / WhatsApp / address fields bound to salesActions.form. --}}
<div class="flex flex-col gap-4">
    <x-form.input name="buyer_name" label="Nama pembeli" required autocomplete="name" placeholder="Contoh: Pak Slamet"
        x-model="form.buyer_name" alpine-error="errors.buyer_name" />
    <x-form.input name="buyer_whatsapp" label="Nomor WhatsApp pembeli" type="tel" icon="whatsapp" required inputmode="tel"
        autocomplete="tel" placeholder="0812 3456 7890" hint="Dipakai untuk mengirim tanda terima. Pembeli yang sama dikenali dari nomornya."
        x-model="form.buyer_whatsapp" alpine-error="errors.buyer_whatsapp" />
    <x-form.textarea name="buyer_address" label="Alamat pembeli" optional rows="2" placeholder="Desa / kecamatan"
        x-model="form.buyer_address" alpine-error="errors.buyer_address" />
</div>
