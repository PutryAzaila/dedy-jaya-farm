{{--
    Booking & sale action sheets (Alpine `salesActions`, resources/js/pages/dashboard/sales/actions.js).
    Include once per page. Open with $dispatch('sales-action', { action: 'book'|'sell'|'edit-booking'|'cancel-booking'
    |'confirm-request'|'reject-request'|'correct-sale'|'receipt', animal, booking, request, sale, receipt }).
    Every form has a "periksa dulu" summary before anything is saved. Booking = orange (accent), sale = green (brand).
--}}
@php
    $summaryRow = 'flex items-start justify-between gap-4 border-b border-line py-3 last:border-0';
@endphp
<div x-data="salesActions({ defaultExpiryDays: @js((int) config('farm.booking_default_expiry_days', 7)) })"
    @sales-action.window="start($event.detail)" @overlay-closed.window="onClosed($event)">

    {{-- ============ NEW SALE (walk-in buyer, no booking): choose the animal first ============ --}}
    <x-ui.modal name="sales-new-sale" title="Jual ternak" description="Untuk pembeli yang datang langsung tanpa booking. Pilih ternaknya dulu.">
        <x-slot:icon><x-ui.icon name="cash" class="size-6" /></x-slot:icon>
        <template x-if="active === 'new-sale'">
            <div class="flex flex-col gap-4 pb-2">
                <p x-show="pickError" x-cloak class="rounded-xl bg-danger-50 p-3 font-semibold text-danger-700" role="alert" x-text="pickError"></p>
                <x-form.combobox name="" id="sales-sell-animal" label="Ternak yang dijual" url="sales/animal-options" label-key="display_name" description-key="tag_number"
                    placeholder="Ketik nama atau nomor ternak" icon="search" hint="Hanya ternak yang masih tersedia atau sudah dibooking."
                    @change="pickSaleAnimal($event.detail.option)" />
                <p x-show="picking" x-cloak class="flex items-center gap-2 text-ink-muted" role="status"><x-ui.icon name="refresh" class="size-5 animate-spin" /> Menyiapkan formulir penjualan…</p>
            </div>
        </template>
        <x-slot:footer>
            <x-ui.button variant="secondary" size="lg" @click="closeSheet()">Tutup</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
    {{-- ============ BOOKING ============ --}}
    <x-ui.modal name="sales-book" title="Booking ternak" description="Ternak disimpan untuk pembeli yang sudah membayar uang muka (DP).">
        <x-slot:icon><x-ui.icon name="clock" class="size-6 text-accent-700" /></x-slot:icon>
        <template x-if="active === 'book'">
            <div class="flex flex-col gap-5 pb-2">
                @include('pages.dashboard.sales.partials.animal-summary')
                @include('pages.dashboard.sales.partials.general-error')

                <div x-show="step === 'form'" class="flex flex-col gap-5">
                    @include('pages.dashboard.sales.partials.buyer-fields')
                    <x-form.rupiah name="down_payment" label="Uang muka (DP)" model="form.down_payment" alpine-error="errors.down_payment" />
                    @include('pages.dashboard.sales.partials.deadline-field')
                    <x-form.textarea name="note" label="Catatan" optional rows="2" placeholder="Misal: diambil sebelum Idul Adha" x-model="form.note" />
                </div>

                <div x-show="step === 'review'" x-cloak class="flex flex-col gap-3">
                    <p class="text-lg font-bold text-brand-900">Periksa lagi sebelum disimpan</p>
                    <dl class="rounded-2xl bg-accent-50 px-4 ring-1 ring-accent-200">
                        <div class="{{ $summaryRow }}"><dt class="text-ink-muted">Pembeli</dt><dd class="text-right font-bold" x-text="form.buyer_name"></dd></div>
                        <div class="{{ $summaryRow }}"><dt class="text-ink-muted">WhatsApp</dt><dd class="nums text-right font-bold" x-text="form.buyer_whatsapp"></dd></div>
                        <div class="{{ $summaryRow }}"><dt class="text-ink-muted">Uang muka (DP)</dt><dd class="nums text-right text-lg font-extrabold text-accent-800" x-text="$fmt.rupiah(form.down_payment)"></dd></div>
                        <div class="{{ $summaryRow }}"><dt class="text-ink-muted">Batas waktu</dt><dd class="text-right font-bold" x-text="expiryLabel"></dd></div>
                    </dl>
                    <p class="text-ink-muted">Setelah disimpan, status ternak menjadi <strong class="text-accent-800">Sudah dipesan</strong> dan pembeli lain tidak bisa memesannya.</p>
                </div>
            </div>
        </template>
        <x-slot:footer>
            <template x-if="step === 'form'">
                <x-ui.button variant="accent" size="lg" block icon-right="arrow-right" @click="review()">Lanjut, periksa dulu</x-ui.button>
            </template>
            <template x-if="step === 'review'">
                <div class="flex w-full flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <x-ui.button variant="secondary" size="lg" icon="edit" @click="backToForm()" ::disabled="saving">Ubah</x-ui.button>
                    <x-ui.button variant="accent" size="lg" icon="check" loading-when="saving" @click="submit()">Ya, booking sekarang</x-ui.button>
                </div>
            </template>
        </x-slot:footer>
    </x-ui.modal>

    {{-- ============ SALE ============ --}}
    <x-ui.modal name="sales-sell" title="Catat penjualan" description="Tandai ternak sudah laku. Ternak keluar dari katalog dan QR-nya dilepas.">
        <x-slot:icon><x-ui.icon name="cash" class="size-6" /></x-slot:icon>
        <template x-if="active === 'sell'">
            <div class="flex flex-col gap-5 pb-2">
                @include('pages.dashboard.sales.partials.animal-summary')
                @include('pages.dashboard.sales.partials.general-error')

                <div x-show="step === 'form'" class="flex flex-col gap-5">
                    <template x-if="booking">
                        <div class="flex flex-col gap-3 rounded-2xl bg-accent-50 p-4 ring-1 ring-accent-200">
                            <p class="text-accent-800"><strong>Sudah dibooking</strong> oleh <strong x-text="booking.buyer?.name"></strong>
                                dengan DP <strong class="nums" x-text="$fmt.rupiah(booking.down_payment)"></strong>.</p>
                            <x-form.toggle name="use_other_buyer" label="Dijual ke pembeli lain" description="Nyalakan jika bukan pembeli yang sudah booking." x-model="useOtherBuyer" />
                            <p x-show="useOtherBuyer" class="text-sm font-semibold text-danger-700" role="status">
                                Booking <span x-text="booking.buyer?.name"></span> akan dibatalkan otomatis dan DP-nya tidak dihitung.
                                Urus pengembalian DP langsung dengan pembeli lama.
                            </p>
                        </div>
                    </template>
                    <template x-if="!booking || useOtherBuyer">
                        <div>@include('pages.dashboard.sales.partials.buyer-fields')</div>
                    </template>
                    <x-form.rupiah name="sale_amount" label="Harga jual (total)" model="form.sale_amount" alpine-error="errors.sale_amount" />
                    <template x-if="booking && !useOtherBuyer && form.sale_amount">
                        <p class="rounded-2xl bg-brand-50 p-4 text-brand-900">Sisa yang dibayar pembeli:
                            <strong class="nums text-lg" x-text="$fmt.rupiah(remainingAmount)"></strong></p>
                    </template>
                    <x-form.date name="sold_at" label="Tanggal jual" max="today" x-model="form.sold_at" alpine-error="errors.sold_at" />
                    <x-form.textarea name="note" label="Catatan" optional rows="2" placeholder="Misal: lunas tunai, diantar Sabtu" x-model="form.note" />
                </div>

                <div x-show="step === 'review'" x-cloak class="flex flex-col gap-3">
                    <p class="text-lg font-bold text-brand-900">Periksa lagi sebelum disimpan</p>
                    <dl class="rounded-2xl bg-brand-50 px-4 ring-1 ring-brand-200">
                        <div class="{{ $summaryRow }}"><dt class="text-ink-muted">Pembeli</dt>
                            <dd class="text-right font-bold" x-text="booking && !useOtherBuyer ? booking.buyer?.name : form.buyer_name"></dd></div>
                        <div class="{{ $summaryRow }}"><dt class="text-ink-muted">Harga jual</dt>
                            <dd class="nums text-right text-lg font-extrabold text-brand-800" x-text="$fmt.rupiah(form.sale_amount)"></dd></div>
                        <template x-if="booking && !useOtherBuyer">
                            <div class="{{ $summaryRow }}"><dt class="text-ink-muted">Sisa pembayaran</dt>
                                <dd class="nums text-right font-bold" x-text="$fmt.rupiah(remainingAmount)"></dd></div>
                        </template>
                        <div class="{{ $summaryRow }}"><dt class="text-ink-muted">Tanggal jual</dt>
                            <dd class="text-right font-bold" x-text="$fmt.formatDateLong(form.sold_at)"></dd></div>
                    </dl>
                    <template x-if="booking && useOtherBuyer">
                        <x-ui.alert tone="danger">Booking <strong x-text="booking.buyer?.name"></strong> (DP <span class="nums" x-text="$fmt.rupiah(booking.down_payment)"></span>) akan dibatalkan.</x-ui.alert>
                    </template>
                    <x-ui.alert tone="warn">Pastikan uangnya sudah diterima. Penjualan hanya bisa dibatalkan oleh pemilik lewat <strong>menu ⋯ → Batalkan penjualan</strong>.</x-ui.alert>
                </div>
            </div>
        </template>
        <x-slot:footer>
            <template x-if="step === 'form'">
                <x-ui.button size="lg" block icon-right="arrow-right" @click="review()">Lanjut, periksa dulu</x-ui.button>
            </template>
            <template x-if="step === 'review'">
                <div class="flex w-full flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <x-ui.button variant="secondary" size="lg" icon="edit" @click="backToForm()" ::disabled="saving">Ubah</x-ui.button>
                    <x-ui.button size="lg" icon="check" loading-when="saving" @click="submit()">Ya, tandai terjual</x-ui.button>
                </div>
            </template>
        </x-slot:footer>
    </x-ui.modal>

    {{-- ============ EDIT BOOKING ============ --}}
    <x-ui.modal name="sales-edit-booking" title="Ubah booking" description="Perpanjang batas waktu atau ubah jumlah DP.">
        <template x-if="active === 'edit-booking'">
            <div class="flex flex-col gap-5 pb-2">
                @include('pages.dashboard.sales.partials.animal-summary')
                @include('pages.dashboard.sales.partials.general-error')
                <p class="text-ink-muted">Pembeli: <strong class="text-brand-900" x-text="booking?.buyer?.name"></strong></p>
                <x-form.rupiah name="down_payment" label="Uang muka (DP)" model="form.down_payment" alpine-error="errors.down_payment" />
                @include('pages.dashboard.sales.partials.deadline-field')
                <x-form.textarea name="note" label="Catatan" optional rows="2" x-model="form.note" />
            </div>
        </template>
        <x-slot:footer>
            <x-ui.button variant="accent" size="lg" block icon="check" loading-when="saving" @click="submit()">Simpan perubahan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- ============ CANCEL BOOKING ============ --}}
    <x-ui.modal name="sales-cancel-booking" title="Batalkan booking?" description="Ternak akan kembali Tersedia dan tampil lagi di katalog.">
        <x-slot:icon><x-ui.icon name="x" class="size-6 text-danger-700" /></x-slot:icon>
        <template x-if="active === 'cancel-booking'">
            <div class="flex flex-col gap-5 pb-2">
                @include('pages.dashboard.sales.partials.animal-summary')
                @include('pages.dashboard.sales.partials.general-error')
                <dl class="rounded-2xl bg-white px-4 ring-1 ring-cream-300">
                    <div class="{{ $summaryRow }}"><dt class="text-ink-muted">Pembeli</dt><dd class="text-right font-bold" x-text="booking?.buyer?.name"></dd></div>
                    <div class="{{ $summaryRow }}"><dt class="text-ink-muted">DP</dt><dd class="nums text-right font-bold" x-text="$fmt.rupiah(booking?.down_payment)"></dd></div>
                </dl>
                @include('pages.dashboard.sales.partials.reason-field', ['reasons' => 'cancelReasons', 'label' => 'Kenapa dibatalkan?'])
                <p class="text-sm text-ink-muted">Jika DP dikembalikan atau tidak, tulis juga di alasan supaya tercatat.</p>
            </div>
        </template>
        <x-slot:footer>
            <x-ui.button variant="secondary" size="lg" @click="closeSheet()">Tidak jadi</x-ui.button>
            <x-ui.button variant="danger" size="lg" icon="x" loading-when="saving" @click="submit()">Ya, batalkan booking</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- ============ CONFIRM REQUEST ============ --}}
    <x-ui.modal name="sales-confirm-request" title="Terima booking" description="Lakukan setelah pembeli membayar DP. Ternak lalu berstatus Sudah dipesan.">
        <x-slot:icon><x-ui.icon name="check-circle" class="size-6 text-accent-700" /></x-slot:icon>
        <template x-if="active === 'confirm-request'">
            <div class="flex flex-col gap-5 pb-2">
                @include('pages.dashboard.sales.partials.animal-summary')
                @include('pages.dashboard.sales.partials.general-error')
                <div class="flex flex-col gap-1 rounded-2xl bg-white p-4 ring-1 ring-cream-300">
                    <p class="font-bold text-brand-900" x-text="request?.buyer?.name"></p>
                    <p class="nums text-ink-muted" x-text="request?.buyer?.whatsapp_display"></p>
                    <template x-if="request?.message"><p class="mt-2 rounded-xl bg-cream-100 p-3 italic" x-text="`“${request.message}”`"></p></template>
                </div>
                <x-form.rupiah name="down_payment" label="DP yang sudah diterima" model="form.down_payment" alpine-error="errors.down_payment" />
                @include('pages.dashboard.sales.partials.deadline-field')
            </div>
        </template>
        <x-slot:footer>
            <x-ui.button variant="accent" size="lg" block icon="check" loading-when="saving" @click="submit()">Terima booking</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- ============ REJECT REQUEST ============ --}}
    <x-ui.modal name="sales-reject-request" title="Tolak permintaan?" description="Permintaan disimpan sebagai ditolak. Ternak tetap Tersedia.">
        <template x-if="active === 'reject-request'">
            <div class="flex flex-col gap-5 pb-2">
                @include('pages.dashboard.sales.partials.animal-summary')
                @include('pages.dashboard.sales.partials.general-error')
                <p class="text-ink-muted">Dari: <strong class="text-brand-900" x-text="request?.buyer?.name"></strong></p>
                @include('pages.dashboard.sales.partials.reason-field', ['reasons' => 'rejectReasons', 'label' => 'Kenapa ditolak?'])
                <p class="text-sm text-ink-muted">Sebaiknya kabari pembeli lewat WhatsApp juga.</p>
            </div>
        </template>
        <x-slot:footer>
            <x-ui.button variant="secondary" size="lg" @click="closeSheet()">Tidak jadi</x-ui.button>
            <x-ui.button variant="danger" size="lg" loading-when="saving" @click="submit()">Ya, tolak</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- ============ CORRECT SALE ============ --}}
    <x-ui.modal name="sales-correct-sale" title="Batalkan penjualan (salah catat)" description="Pakai ini hanya jika penjualan salah dicatat. Status ternak akan dikembalikan.">
        <x-slot:icon><x-ui.icon name="undo" class="size-6 text-danger-700" /></x-slot:icon>
        <template x-if="active === 'correct-sale'">
            <div class="flex flex-col gap-5 pb-2">
                @include('pages.dashboard.sales.partials.animal-summary')
                @include('pages.dashboard.sales.partials.general-error')
                <dl class="rounded-2xl bg-white px-4 ring-1 ring-cream-300">
                    <div class="{{ $summaryRow }}"><dt class="text-ink-muted">Pembeli</dt><dd class="text-right font-bold" x-text="sale?.buyer?.name"></dd></div>
                    <div class="{{ $summaryRow }}"><dt class="text-ink-muted">Harga jual</dt><dd class="nums text-right font-bold" x-text="$fmt.rupiah(sale?.sale_amount)"></dd></div>
                    <div class="{{ $summaryRow }}"><dt class="text-ink-muted">Tanggal jual</dt><dd class="text-right font-bold" x-text="$fmt.formatDateLong(sale?.sold_at)"></dd></div>
                </dl>
                <x-ui.alert tone="danger" title="Yang akan terjadi">
                    <ul class="list-disc pl-5">
                        <li>Catatan penjualan dihapus, tapi salinannya tetap disimpan di riwayat koreksi.</li>
                        <li x-text="sale?.booking_id ? 'Ternak kembali berstatus Sudah dipesan (booking lama aktif lagi).' : 'Ternak kembali berstatus Tersedia.'"></li>
                        <li>QR tidak dipasang ulang otomatis. Pasang lagi dari menu QR bila perlu.</li>
                    </ul>
                </x-ui.alert>
                <x-form.textarea name="reason" label="Alasan pembatalan" rows="3" placeholder="Contoh: salah pilih ternak, pembeli batal sebelum bayar"
                    x-model="form.reason" alpine-error="errors.reason" />
            </div>
        </template>
        <x-slot:footer>
            <x-ui.button variant="secondary" size="lg" @click="closeSheet()">Tidak jadi</x-ui.button>
            <x-ui.button variant="danger" size="lg" icon="undo" loading-when="saving" @click="submit()">Ya, batalkan penjualan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- ============ RECEIPT ============ --}}
    <x-ui.modal name="sales-receipt" title="Kirim ke pembeli" description="Kirim ringkasan ini lewat WhatsApp sebagai tanda terima.">
        <x-slot:icon><x-ui.icon name="whatsapp" class="size-6 text-whatsapp-dark" /></x-slot:icon>
        <template x-if="active === 'receipt'">
            <div class="flex flex-col gap-4 pb-2">
                <p class="text-lg font-bold text-brand-900" x-text="receiptTitle"></p>
                <p x-show="receiptNote" x-cloak class="flex items-start gap-2 rounded-xl bg-success-50 p-3 text-success-700" role="status"><x-ui.icon name="check-circle" class="mt-0.5 size-5 shrink-0" /><span x-text="receiptNote"></span></p>
                <pre class="rounded-2xl bg-white p-4 font-sans text-base whitespace-pre-wrap text-ink ring-1 ring-cream-300" x-text="receipt?.text"></pre>
            </div>
        </template>
        <x-slot:footer>
            <x-ui.button variant="secondary" size="lg" icon="check" @click="copyReceipt()">Salin teks</x-ui.button>
            <a :href="receipt?.whatsapp_url" target="_blank" rel="noopener"
                class="focus-ring inline-flex min-h-14 items-center justify-center gap-2 rounded-control bg-whatsapp px-6 text-lg font-bold text-white hover:bg-whatsapp-dark">
                <x-ui.icon name="whatsapp" class="size-6" /> Kirim lewat WhatsApp
            </a>
        </x-slot:footer>
    </x-ui.modal>
</div>
