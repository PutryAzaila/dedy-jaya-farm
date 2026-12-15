{{--
    Booking & sale sheets (Alpine `salesActions`, resources/js/pages/dashboard/sales/actions.js). Include once per page.
    Open with $dispatch('sales-action', { action, animal, booking, request, sale, receipt }):
      form sheets  new-sale · book · sell · edit-booking · confirm-request · receipt
      no sheet     cancel-booking · reject-request · correct-sale → shared confirm dialog with a required reason
    Book / sell / confirm-request ask the shared confirm dialog (summary) before saving.
    Layout of every sheet: animal row → sections (heading + fields) → footer "Batal" + primary action (last).
    Booking = orange (accent), sale = green (brand).
--}}
@php
    $section = 'flex min-w-0 flex-col gap-4';
    $heading = 'text-sm font-bold tracking-wide text-ink-muted uppercase';
@endphp
<div x-data="salesActions({ defaultExpiryDays: @js((int) config('farm.booking_default_expiry_days', 7)) })"
    @sales-action.window="start($event.detail)" @overlay-closed.window="onClosed($event)">

    {{-- ============ NEW SALE (walk-in buyer, no booking): choose the animal first ============ --}}
    <x-ui.modal name="sales-new-sale" title="Jual ternak" description="Untuk pembeli yang datang langsung tanpa booking.">
        <x-slot:icon><x-ui.icon name="cash" class="size-6" /></x-slot:icon>
        <template x-if="active === 'new-sale'">
            <div class="flex flex-col gap-4">
                <x-form.combobox name="" id="sales-sell-animal" label="Ternak yang dijual" url="sales/animal-options" label-key="display_name" description-key="tag_number"
                    placeholder="Ketik nama atau nomor ternak" icon="search" hint="Hanya ternak yang masih tersedia atau sudah dibooking."
                    @change="pickSaleAnimal($event.detail.option)" />
                <p x-show="pickError" x-cloak class="flex items-start gap-2 rounded-xl bg-danger-50 p-3 font-semibold text-danger-700" role="alert">
                    <x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" /><span x-text="pickError"></span>
                </p>
                <p x-show="picking" x-cloak class="flex items-center gap-2 text-ink-muted" role="status"><x-ui.icon name="refresh" class="size-5 animate-spin" /> Menyiapkan formulir penjualan…</p>
            </div>
        </template>
        <x-slot:footer>
            <x-ui.button variant="secondary" size="lg" @click="closeSheet()">Batal</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- ============ BOOKING ============ --}}
    <x-ui.modal name="sales-book" title="Booking ternak" description="Simpan ternak untuk pembeli yang sudah membayar uang muka (DP).">
        <x-slot:icon><x-ui.icon name="clock" class="size-6 text-accent-700" /></x-slot:icon>
        <template x-if="active === 'book'">
            <div class="flex flex-col gap-6">
                @include('pages.dashboard.sales.partials.animal-summary')
                @include('pages.dashboard.sales.partials.general-error')
                <section class="{{ $section }}">
                    <h3 class="{{ $heading }}">Pembeli</h3>
                    @include('pages.dashboard.sales.partials.buyer-fields')
                </section>
                <section class="{{ $section }}">
                    <h3 class="{{ $heading }}">Booking</h3>
                    <x-form.rupiah name="down_payment" label="Uang muka (DP)" model="form.down_payment" alpine-error="errors.down_payment" />
                    @include('pages.dashboard.sales.partials.deadline-field')
                    <x-form.textarea name="note" label="Catatan" optional rows="2" placeholder="Misal: diambil sebelum Idul Adha" x-model="form.note" />
                </section>
            </div>
        </template>
        <x-slot:footer>
            <x-ui.button variant="secondary" size="lg" @click="closeSheet()" ::disabled="saving">Batal</x-ui.button>
            <x-ui.button variant="accent" size="lg" icon="check" loading-when="saving" @click="save()">Simpan booking</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- ============ SALE ============ --}}
    <x-ui.modal name="sales-sell" title="Tandai terjual" description="Ternak keluar dari katalog dan QR-nya dilepas otomatis.">
        <x-slot:icon><x-ui.icon name="cash" class="size-6" /></x-slot:icon>
        <template x-if="active === 'sell'">
            <div class="flex flex-col gap-6">
                @include('pages.dashboard.sales.partials.animal-summary')
                @include('pages.dashboard.sales.partials.general-error')

                <template x-if="booking">
                    <div class="flex flex-col gap-3 rounded-2xl bg-accent-50 p-4 ring-1 ring-inset ring-accent-200">
                        <p class="text-accent-800">Sudah dibooking oleh <strong x-text="booking.buyer?.name"></strong>
                            dengan DP <strong class="nums" x-text="$fmt.rupiah(booking.down_payment)"></strong>.</p>
                        <x-form.toggle name="use_other_buyer" label="Dijual ke pembeli lain" description="Booking ini dibatalkan otomatis dan DP-nya tidak dihitung." x-model="useOtherBuyer" compact />
                    </div>
                </template>

                <template x-if="!sellsToBooker">
                    <section class="{{ $section }}">
                        <h3 class="{{ $heading }}">Pembeli</h3>
                        @include('pages.dashboard.sales.partials.buyer-fields')
                    </section>
                </template>

                <section class="{{ $section }}">
                    <h3 class="{{ $heading }}">Pembayaran</h3>
                    <x-form.rupiah name="sale_amount" label="Harga jual (total)" model="form.sale_amount" alpine-error="errors.sale_amount" />
                    <template x-if="sellsToBooker && form.sale_amount">
                        <p class="flex items-center justify-between gap-4 rounded-2xl bg-brand-50 px-4 py-3 text-brand-900 ring-1 ring-inset ring-brand-200">
                            <span>Sisa yang dibayar pembeli</span>
                            <strong class="nums text-lg" x-text="$fmt.rupiah(remainingAmount)"></strong>
                        </p>
                    </template>
                    <x-form.date name="sold_at" label="Tanggal jual" max="today" x-model="form.sold_at" alpine-error="errors.sold_at" />
                    <x-form.textarea name="note" label="Catatan" optional rows="2" placeholder="Misal: lunas tunai, diantar Sabtu" x-model="form.note" />
                </section>
            </div>
        </template>
        <x-slot:footer>
            <x-ui.button variant="secondary" size="lg" @click="closeSheet()" ::disabled="saving">Batal</x-ui.button>
            <x-ui.button size="lg" icon="check" loading-when="saving" @click="save()">Tandai terjual</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- ============ EDIT / EXTEND BOOKING ============ --}}
    <x-ui.modal name="sales-edit-booking" title="Ubah booking" description="Perpanjang batas pelunasan atau ubah jumlah DP.">
        <x-slot:icon><x-ui.icon name="edit" class="size-6 text-accent-700" /></x-slot:icon>
        <template x-if="active === 'edit-booking'">
            <div class="flex flex-col gap-6">
                @include('pages.dashboard.sales.partials.animal-summary')
                @include('pages.dashboard.sales.partials.general-error')
                <section class="{{ $section }}">
                    <h3 class="{{ $heading }}">Booking <span class="font-semibold tracking-normal normal-case" x-text="booking?.buyer?.name ? `· ${booking.buyer.name}` : ''"></span></h3>
                    <x-form.rupiah name="down_payment" label="Uang muka (DP)" model="form.down_payment" alpine-error="errors.down_payment" />
                    @include('pages.dashboard.sales.partials.deadline-field')
                    <x-form.textarea name="note" label="Catatan" optional rows="2" x-model="form.note" />
                </section>
            </div>
        </template>
        <x-slot:footer>
            <x-ui.button variant="secondary" size="lg" @click="closeSheet()" ::disabled="saving">Batal</x-ui.button>
            <x-ui.button variant="accent" size="lg" icon="check" loading-when="saving" @click="save()">Simpan perubahan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- ============ CONFIRM A WEBSITE BOOKING REQUEST ============ --}}
    <x-ui.modal name="sales-confirm-request" title="Terima permintaan booking" description="Lakukan setelah pembeli membayar DP.">
        <x-slot:icon><x-ui.icon name="check-circle" class="size-6 text-accent-700" /></x-slot:icon>
        <template x-if="active === 'confirm-request'">
            <div class="flex flex-col gap-6">
                @include('pages.dashboard.sales.partials.animal-summary')
                @include('pages.dashboard.sales.partials.general-error')
                <section class="{{ $section }}">
                    <h3 class="{{ $heading }}">Pembeli</h3>
                    <div class="flex flex-col gap-1 rounded-2xl bg-white p-4 ring-1 ring-inset ring-cream-300">
                        <p class="font-bold text-brand-900" x-text="request?.buyer?.name"></p>
                        <p class="nums text-ink-muted" x-text="request?.buyer?.whatsapp_display"></p>
                        <template x-if="request?.message"><p class="mt-2 rounded-xl bg-cream-100 p-3 break-words italic" x-text="`“${request.message}”`"></p></template>
                    </div>
                </section>
                <section class="{{ $section }}">
                    <h3 class="{{ $heading }}">Booking</h3>
                    <x-form.rupiah name="down_payment" label="DP yang sudah diterima" model="form.down_payment" alpine-error="errors.down_payment" />
                    @include('pages.dashboard.sales.partials.deadline-field')
                </section>
            </div>
        </template>
        <x-slot:footer>
            <x-ui.button variant="secondary" size="lg" @click="closeSheet()" ::disabled="saving">Batal</x-ui.button>
            <x-ui.button variant="accent" size="lg" icon="check" loading-when="saving" @click="save()">Terima booking</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- ============ RECEIPT ============ --}}
    <x-ui.modal name="sales-receipt" title="Kirim ke pembeli" description="Kirim ringkasan ini lewat WhatsApp sebagai tanda terima.">
        <x-slot:icon><x-ui.icon name="whatsapp" class="size-6 text-whatsapp-dark" /></x-slot:icon>
        <template x-if="active === 'receipt'">
            <div class="flex flex-col gap-4">
                <p class="text-lg font-bold text-brand-900" x-text="receiptTitle"></p>
                <p x-show="receiptNote" x-cloak class="flex items-start gap-2 rounded-xl bg-success-50 p-3 text-success-700" role="status"><x-ui.icon name="check-circle" class="mt-0.5 size-5 shrink-0" /><span x-text="receiptNote"></span></p>
                <pre class="rounded-2xl bg-white p-4 font-sans text-base break-words whitespace-pre-wrap text-ink ring-1 ring-inset ring-cream-300" x-text="receipt?.text"></pre>
            </div>
        </template>
        <x-slot:footer>
            <x-ui.button variant="secondary" size="lg" icon="check" @click="copyReceipt()">Salin teks</x-ui.button>
            <x-ui.button variant="whatsapp" size="lg" icon="whatsapp" ::href="receipt?.whatsapp_url" href="#" target="_blank" rel="noopener">Kirim lewat WhatsApp</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
