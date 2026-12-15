import { api } from '../../../lib/api';
import { notify } from '../../../lib/notify';
import * as fmt from '../../../lib/format';

/**
 * Booking & sale actions shared by /dashboard/penjualan and the animal "Booking & Jual" tab.
 *
 * Open from anywhere:  $dispatch('sales-action', { action: 'book', animal, ... })
 *   form sheets:  new-sale {} (pick an animal, then continues as sell) · book {animal} · sell {animal, booking?}
 *                 edit-booking {booking} · confirm-request {request} · receipt {receipt, title}
 *   confirm dialog with a required reason (shared <x-ui.confirm-dialog>, no sheet):
 *                 cancel-booking {booking} · reject-request {request} · correct-sale {sale}
 * Crucial form actions (book, sell, confirm-request) ask the shared confirm dialog with a summary before saving.
 * After a successful change it dispatches window event 'sales-changed' { action, data } so lists can refresh.
 * Markup: resources/views/pages/dashboard/sales/partials/action-sheets.blade.php
 *
 * Note: the sheet markup runs inside <x-ui.modal>'s `overlay` scope (open, name, payload, show, close, …).
 * Never give this component a member with one of those names: the overlay's would shadow it.
 */

const SHEETS = {
    'new-sale': 'sales-new-sale',
    book: 'sales-book',
    sell: 'sales-sell',
    'edit-booking': 'sales-edit-booking',
    'confirm-request': 'sales-confirm-request',
    receipt: 'sales-receipt',
};

/** Actions that only need a reason: handled by the shared confirm dialog. */
const REASON_ACTIONS = ['cancel-booking', 'reject-request', 'correct-sale'];

/** Form actions that change the animal's status: confirmed with a summary before saving. */
const CONFIRMED_ACTIONS = ['book', 'sell', 'confirm-request'];

const FIELD_KEYS = ['buyer_name', 'buyer_whatsapp', 'buyer_address', 'down_payment', 'expires_at', 'note', 'sale_amount', 'sold_at', 'reason'];

export const CANCEL_REASONS = ['Pembeli tidak jadi membeli', 'Pelunasan tidak dibayar', 'Salah input'];
export const REJECT_REASONS = ['Ternak sudah dipesan orang lain', 'Pembeli tidak bisa dihubungi', 'Harga belum cocok'];

/** "Bima · DJF-1001" (an unnamed animal's display name already is "Sapi DJF-1001"). */
export function animalText(animal) {
    const name = animal?.display_name ?? '';
    const tag = animal?.tag_number ?? '';

    return tag && !name.includes(tag) ? [name, tag].filter(Boolean).join(' · ') : name || tag;
}

export function registerSalesActions(Alpine) {
    /** $sales.toneClass(tone), $sales.deadline(booking) inside list templates. */
    Alpine.magic('sales', () => ({ toneClass, deadline: bookingDeadline }));

    Alpine.data('salesActions', ({ defaultExpiryDays = 7 } = {}) => ({
        active: null,
        saving: false,
        errors: {},
        generalError: null,
        animal: null,
        booking: null,
        request: null,
        sale: null,
        receipt: null,
        receiptTitle: '',
        receiptNote: '',
        picking: false,
        pickError: null,
        form: {},
        useOtherBuyer: false,
        noDeadline: false,
        /** Buyer already saved under the typed WhatsApp number (looked up before the summary), or null. */
        existingBuyer: null,

        get expiryLabel() {
            if (this.noDeadline || !this.form.expires_at) {
                return 'Tanpa batas waktu';
            }

            const days = fmt.daysFromToday(this.form.expires_at);

            return `${fmt.formatDateLong(this.form.expires_at, { withDay: true })} (${days === 0 ? 'hari ini' : `${days} hari lagi`})`;
        },

        /** The sale goes to the buyer who booked (their DP counts). */
        get sellsToBooker() {
            return Boolean(this.booking) && !this.useOtherBuyer;
        },

        /** The form asks for the buyer's name and WhatsApp (new booking, or a sale to someone other than the booker). */
        get needsBuyerFields() {
            return this.active === 'book' || (this.active === 'sell' && !this.sellsToBooker);
        },

        /**
         * The saved buyer's name when the typed WhatsApp belongs to a buyer saved under another name. Saving renames
         * that buyer in every booking and sale, so the summary says so.
         */
        get renamedBuyerFrom() {
            const saved = String(this.existingBuyer?.name ?? '').trim();
            const typed = String(this.form.buyer_name ?? '').trim();

            return this.needsBuyerFields && saved !== '' && saved.toLocaleLowerCase('id') !== typed.toLocaleLowerCase('id') ? saved : null;
        },

        get remainingAmount() {
            const downPayment = this.sellsToBooker ? this.booking.down_payment : 0;

            return Math.max(0, (Number(this.form.sale_amount) || 0) - (downPayment || 0));
        },

        start(detail = {}) {
            if (REASON_ACTIONS.includes(detail.action)) {
                return this.askWithReason(detail);
            }

            const sheet = SHEETS[detail.action];

            if (!sheet) {
                return;
            }

            this.load(detail);
            // Window events: the element that started the action may sit in a sheet that has just closed (x-if removed it).
            window.dispatchEvent(new CustomEvent('open-modal', { detail: sheet }));
        },

        load(detail) {
            this.reset();
            this.animal = detail.animal ?? detail.booking?.animal ?? detail.request?.animal ?? detail.sale?.animal ?? null;
            this.booking = detail.booking ?? null;
            this.request = detail.request ?? null;
            this.sale = detail.sale ?? null;
            this.receipt = detail.receipt ?? null;
            this.receiptTitle = detail.title ?? 'Kirim ke pembeli';
            this.receiptNote = detail.note ?? '';
            this.active = detail.action;
            this.form = this.initialForm(detail.action);
        },

        reset() {
            this.saving = false;
            this.errors = {};
            this.generalError = null;
            this.useOtherBuyer = false;
            this.noDeadline = false;
            this.picking = false;
            this.pickError = null;
        },

        closeSheet() {
            if (SHEETS[this.active]) {
                window.dispatchEvent(new CustomEvent('close-modal', { detail: SHEETS[this.active] }));
            }
        },

        onClosed(event) {
            if (this.active && SHEETS[this.active] === event.detail?.name) {
                this.active = null;
            }
        },

        initialForm(action) {
            const defaultExpiry = fmt.todayIso(defaultExpiryDays);

            switch (action) {
                case 'book':
                    return { buyer_name: '', buyer_whatsapp: '', buyer_address: '', down_payment: null, expires_at: defaultExpiry, note: '' };
                case 'sell':
                    return { buyer_name: '', buyer_whatsapp: '', buyer_address: '', sale_amount: null, sold_at: fmt.todayIso(), note: '' };
                case 'edit-booking':
                    this.noDeadline = !this.booking?.expires_at;

                    return {
                        down_payment: this.booking?.down_payment ?? null,
                        expires_at: this.booking?.expires_at ?? defaultExpiry,
                        note: this.booking?.note ?? '',
                    };
                case 'confirm-request':
                    return { down_payment: null, expires_at: defaultExpiry, note: '' };
                default:
                    return {};
            }
        },

        /**
         * Fill the buyer fields from an earlier buyer chosen in the lookup combobox.
         */
        pickBuyer(option) {
            if (!option) {
                return;
            }

            this.form.buyer_name = option.name ?? '';
            this.form.buyer_whatsapp = option.whatsapp_display ?? option.whatsapp ?? '';
            this.form.buyer_address = option.address ?? '';
            this.errors = { ...this.errors, buyer_name: null, buyer_whatsapp: null };
        },

        /**
         * Walk-in sale: the animal was chosen, load its booking (if any) and continue in the sale sheet.
         */
        async pickSaleAnimal(option) {
            if (!option || this.picking) {
                return;
            }

            this.picking = true;
            this.pickError = null;

            try {
                const data = (await api.get(`animals/${option.id}/commerce`, null, { silent: true }))?.data;

                if (!data?.can_sell) {
                    this.pickError = `${option.display_name ?? 'Ternak ini'} tidak bisa dijual (statusnya ${data?.animal?.status?.label ?? 'sudah berubah'}).`;

                    return;
                }

                this.closeSheet();
                setTimeout(() => this.start({ action: 'sell', animal: data.animal, booking: data.active_booking }), 320);
            } catch (error) {
                if (!error.isAbort) {
                    this.pickError = failureMessage(error);
                }
            } finally {
                this.picking = false;
            }
        },

        /** The buyer saved under this WhatsApp number (same normalisation as the server), or null. */
        async findBuyerByWhatsapp(whatsapp) {
            const normalized = fmt.normalizeWhatsapp(whatsapp);

            if (!normalized) {
                return null;
            }

            try {
                const response = await api.get('sales/buyers', { search: normalized }, { silent: true });

                return (response?.data ?? []).find((buyer) => buyer.whatsapp === normalized) ?? null;
            } catch {
                return null;
            }
        },

        /** Client-side checks before asking / saving (the server validates again). */
        validate() {
            const errors = {};

            if (this.needsBuyerFields) {
                if (!String(this.form.buyer_name ?? '').trim()) {
                    errors.buyer_name = 'Nama pembeli wajib diisi.';
                }

                if (String(this.form.buyer_whatsapp ?? '').replace(/\D/g, '').length < 9) {
                    errors.buyer_whatsapp = 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.';
                }
            }

            if (['book', 'confirm-request', 'edit-booking'].includes(this.active) && !(Number(this.form.down_payment) > 0)) {
                errors.down_payment = 'Jumlah DP wajib diisi.';
            }

            if (this.active === 'sell' && !(Number(this.form.sale_amount) > 0)) {
                errors.sale_amount = 'Harga jual wajib diisi.';
            }

            this.errors = errors;

            return Object.keys(errors).length === 0;
        },

        /**
         * Summary shown in the shared confirm dialog before a crucial form action is saved.
         *
         * @returns {{title: string, message: string, confirmText: string, details: Array<{label: string, value: string}>}}
         */
        confirmOptions() {
            const animal = { label: 'Ternak', value: animalText(this.animal) };
            const deadline = { label: 'Batas pelunasan', value: this.expiryLabel };
            const renamedFrom = this.renamedBuyerFrom;
            const renameDetail = renamedFrom ? [{ label: 'Nama pembeli', value: `Diganti dari ${renamedFrom}` }] : [];
            const renameNote = renamedFrom
                ? ` Nomor WhatsApp ini sudah tercatat atas nama ${renamedFrom}; namanya diganti menjadi ${String(this.form.buyer_name ?? '').trim()} di semua booking dan penjualannya.`
                : '';

            switch (this.active) {
                case 'book':
                    return {
                        title: 'Simpan booking ini?',
                        message: `Status ternak menjadi Sudah dipesan dan pembeli lain tidak bisa memesannya.${renameNote}`,
                        confirmText: 'Ya, simpan booking',
                        details: [
                            animal,
                            { label: 'Pembeli', value: String(this.form.buyer_name ?? '').trim() },
                            ...renameDetail,
                            { label: 'WhatsApp', value: String(this.form.buyer_whatsapp ?? '').trim() },
                            { label: 'Uang muka (DP)', value: fmt.rupiah(this.form.down_payment) },
                            deadline,
                        ],
                    };
                case 'confirm-request':
                    return {
                        title: 'Terima permintaan booking?',
                        message: 'Lakukan setelah DP diterima. Status ternak menjadi Sudah dipesan.',
                        confirmText: 'Ya, terima booking',
                        details: [
                            animal,
                            { label: 'Pembeli', value: this.request?.buyer?.name ?? '' },
                            { label: 'DP diterima', value: fmt.rupiah(this.form.down_payment) },
                            deadline,
                        ],
                    };
                case 'sell': {
                    const details = [
                        animal,
                        { label: 'Pembeli', value: this.sellsToBooker ? (this.booking.buyer?.name ?? '') : String(this.form.buyer_name ?? '').trim() },
                        ...renameDetail,
                        { label: 'Harga jual', value: fmt.rupiah(this.form.sale_amount) },
                    ];

                    if (this.sellsToBooker) {
                        details.push({ label: 'Sisa pembayaran', value: fmt.rupiah(this.remainingAmount) });
                    }

                    details.push({ label: 'Tanggal jual', value: fmt.formatDateLong(this.form.sold_at) });

                    const cancelsBooking = this.booking && this.useOtherBuyer
                        ? ` Booking ${this.booking.buyer?.name ?? ''} (DP ${fmt.rupiah(this.booking.down_payment)}) ikut dibatalkan.`
                        : '';

                    return {
                        title: 'Tandai ternak ini terjual?',
                        message: `Pastikan uangnya sudah diterima. Ternak keluar dari katalog dan QR-nya dilepas.${cancelsBooking}${renameNote}`,
                        confirmText: 'Ya, tandai terjual',
                        details,
                    };
                }
                default:
                    return null;
            }
        },

        /** Footer button of the form sheets: check, ask (crucial actions), then save. */
        async save() {
            if (this.saving) {
                return;
            }

            if (!this.validate()) {
                this.revealFirstError();

                return;
            }

            if (CONFIRMED_ACTIONS.includes(this.active)) {
                this.existingBuyer = this.needsBuyerFields ? await this.findBuyerByWhatsapp(this.form.buyer_whatsapp) : null;

                if (!(await this.$store.confirm.ask(this.confirmOptions()))) {
                    return;
                }
            }

            await this.submit();
        },

        requestBody() {
            const expiry = this.noDeadline ? null : this.form.expires_at || null;
            const clean = (value) => (String(value ?? '').trim() === '' ? null : String(value).trim());

            switch (this.active) {
                case 'book':
                    return {
                        buyer_name: clean(this.form.buyer_name),
                        buyer_whatsapp: clean(this.form.buyer_whatsapp),
                        buyer_address: clean(this.form.buyer_address),
                        down_payment: Number(this.form.down_payment) || null,
                        expires_at: expiry,
                        note: clean(this.form.note),
                    };
                case 'sell': {
                    const body = { sale_amount: Number(this.form.sale_amount) || null, sold_at: this.form.sold_at || null, note: clean(this.form.note) };

                    if (!this.sellsToBooker) {
                        Object.assign(body, {
                            buyer_name: clean(this.form.buyer_name),
                            buyer_whatsapp: clean(this.form.buyer_whatsapp),
                            buyer_address: clean(this.form.buyer_address),
                        });
                    }

                    return body;
                }
                case 'edit-booking':
                case 'confirm-request':
                    return { down_payment: Number(this.form.down_payment) || null, expires_at: expiry, note: clean(this.form.note) };
                default:
                    return {};
            }
        },

        endpoint(action = this.active, record = null) {
            switch (action) {
                case 'book':
                    return ['post', `animals/${this.animal.id}/bookings`];
                case 'sell':
                    return ['post', `animals/${this.animal.id}/sale`];
                case 'edit-booking':
                    return ['patch', `bookings/${this.booking.id}`];
                case 'confirm-request':
                    return ['post', `booking-requests/${this.request.id}/confirm`];
                case 'cancel-booking':
                    return ['post', `bookings/${record.id}/cancel`];
                case 'reject-request':
                    return ['post', `booking-requests/${record.id}/reject`];
                case 'correct-sale':
                    return ['post', `sales/${record.id}/correction`];
                default:
                    return [null, null];
            }
        },

        async submit() {
            const [method, path] = this.endpoint();
            const action = this.active;
            this.saving = true;
            this.generalError = null;

            try {
                const response = await api[method](path, this.requestBody(), { silent: true });
                this.done(action, response);
                this.closeSheet();

                const receipt = response?.data?.receipt;

                if (receipt && CONFIRMED_ACTIONS.includes(action)) {
                    setTimeout(() => this.start({
                        action: 'receipt',
                        receipt,
                        title: action === 'sell' ? 'Kirim bukti penjualan ke pembeli?' : 'Kirim tanda booking ke pembeli?',
                        note: action === 'sell'
                            ? 'Penjualan sudah tercatat. Jika ternak ini punya QR, QR-nya otomatis dilepas dan siap dipasang ke ternak lain.'
                            : '',
                    }), 320);
                }
            } catch (error) {
                if (error.isValidation) {
                    this.errors = error.fieldErrors ?? {};
                    const general = Object.entries(this.errors).find(([key]) => !FIELD_KEYS.includes(key));
                    this.generalError = general ? general[1] : null;
                } else if (!error.isAbort) {
                    this.generalError = error.data?.message && error.status && error.status < 500 && error.status !== 419
                        ? error.data.message
                        : failureMessage(error);
                }

                this.revealFirstError();
            } finally {
                this.saving = false;
            }
        },

        /** Scroll the sheet body to the first visible error (general message or field), e.g. after a 422. */
        revealFirstError() {
            const sheet = SHEETS[this.active];

            this.$nextTick?.(() => {
                const root = document.querySelector(`[data-overlay-root="${sheet}"]`);
                const alert = [...(root?.querySelectorAll('[role="alert"]') ?? [])].find((element) => element.offsetParent !== null);
                alert?.scrollIntoView({ block: 'center', behavior: 'smooth' });
            });
        },

        done(action, response) {
            notify.success(response?.message ?? 'Tersimpan.');
            window.dispatchEvent(new CustomEvent('sales-changed', { detail: { action, data: response?.data ?? null } }));
        },

        /**
         * Options for the reason-only actions (shared confirm dialog with a required reason).
         */
        reasonOptions(action, record) {
            const animal = record?.animal ?? null;

            switch (action) {
                case 'cancel-booking':
                    return {
                        title: 'Batalkan booking ini?',
                        message: 'Ternak kembali Tersedia dan tampil lagi di katalog. Urus pengembalian DP langsung dengan pembeli.',
                        confirmText: 'Ya, batalkan booking',
                        tone: 'danger',
                        details: [
                            { label: 'Ternak', value: animalText(animal) },
                            { label: 'Pembeli', value: record?.buyer?.name ?? '' },
                            { label: 'DP', value: fmt.rupiah(record?.down_payment) },
                        ],
                        reason: { label: 'Kenapa dibatalkan?', placeholder: `Contoh: ${CANCEL_REASONS[0]}`, hint: 'Tulis juga apakah DP dikembalikan, supaya tercatat.', maxLength: 255 },
                    };
                case 'reject-request':
                    return {
                        title: 'Tolak permintaan booking?',
                        message: 'Permintaan disimpan sebagai ditolak dan ternak tetap Tersedia. Kabari pembeli lewat WhatsApp juga.',
                        confirmText: 'Ya, tolak',
                        tone: 'danger',
                        details: [
                            { label: 'Ternak', value: animalText(animal) },
                            { label: 'Dari', value: record?.buyer?.name ?? '' },
                        ],
                        reason: { label: 'Kenapa ditolak?', placeholder: `Contoh: ${REJECT_REASONS[0]}`, maxLength: 255 },
                    };
                case 'correct-sale':
                    return {
                        title: 'Batalkan penjualan ini?',
                        message: `Hanya untuk penjualan yang salah dicatat. ${record?.booking_id ? 'Ternak kembali Sudah dipesan (booking lama aktif lagi).' : 'Ternak kembali Tersedia.'} Salinannya tetap disimpan di riwayat koreksi; QR tidak dipasang ulang otomatis.`,
                        confirmText: 'Ya, batalkan penjualan',
                        tone: 'danger',
                        details: [
                            { label: 'Ternak', value: animalText(animal) },
                            { label: 'Pembeli', value: record?.buyer?.name ?? '' },
                            { label: 'Harga jual', value: fmt.rupiah(record?.sale_amount) },
                            { label: 'Tanggal jual', value: fmt.formatDateLong(record?.sold_at) },
                        ],
                        reason: { label: 'Alasan pembatalan', placeholder: 'Contoh: salah pilih ternak', maxLength: 1000 },
                    };
                default:
                    return null;
            }
        },

        /** Cancel booking / reject request / correct sale: the confirm dialog asks the reason and runs the request. */
        async askWithReason(detail) {
            const action = detail.action;
            const record = detail.booking ?? detail.request ?? detail.sale ?? null;

            if (!record) {
                return null;
            }

            const [method, path] = this.endpoint(action, record);
            let response = null;

            const reason = await this.$store.confirm.askReason({
                ...this.reasonOptions(action, record),
                action: async (text) => {
                    try {
                        response = await api[method](path, { reason: text }, { silent: true });
                    } catch (error) {
                        throw new Error(error.isValidation || (error.status && error.status < 500 && error.data?.message)
                            ? (Object.values(error.fieldErrors ?? {})[0] ?? error.data?.message)
                            : failureMessage(error));
                    }
                },
            });

            if (reason !== null && response) {
                this.done(action, response);
            }

            return reason;
        },

        toneClass,

        async copyReceipt() {
            if (this.receipt?.text) {
                await this.$clipboard(this.receipt.text, 'Teks sudah disalin. Tempel di WhatsApp.');
            }
        },
    }));
}

/**
 * Plain-language reason why saving failed (validation errors are shown per field instead).
 */
export function failureMessage(error) {
    if (error.isNetwork || error.isTimeout) {
        return 'Gagal menyimpan. Periksa sinyal internet lalu coba lagi.';
    }

    switch (error.status) {
        case 403:
            return 'Akun Anda tidak punya izin untuk tindakan ini.';
        case 404:
            return 'Data ini sudah tidak ada (mungkin sudah diubah orang lain). Tutup lalu muat ulang halaman.';
        case 419:
            return 'Sesi habis. Muat ulang halaman lalu coba lagi.';
        case 429:
            return 'Terlalu sering mencoba. Tunggu sebentar lalu coba lagi.';
        default:
            return 'Gagal menyimpan karena gangguan di server. Coba lagi sebentar lagi.';
    }
}

/**
 * Small helpers used by the list templates.
 */
export function bookingDeadline(booking) {
    if (!booking?.expires_at) {
        return { label: 'Tanpa batas waktu', tone: 'neutral' };
    }

    if (booking.urgency === 'expired') {
        return { label: `Lewat ${Math.abs(booking.days_left)} hari dari batas`, tone: 'danger' };
    }

    if (booking.days_left === 0) {
        return { label: 'Batas waktunya hari ini', tone: 'warning' };
    }

    if (booking.urgency === 'soon') {
        return { label: `Sisa ${booking.days_left} hari`, tone: 'warning' };
    }

    return { label: `Berlaku sampai ${fmt.formatDate(booking.expires_at)}`, tone: 'neutral' };
}

/**
 * Badge classes per semantic tone (same palette as <x-ui.badge>).
 */
export const TONE_CLASSES = {
    neutral: 'bg-cream-200 text-ink-muted ring-cream-300',
    brand: 'bg-brand-50 text-brand-800 ring-brand-200',
    accent: 'bg-accent-50 text-accent-800 ring-accent-200',
    success: 'bg-success-50 text-success-700 ring-success-100',
    warning: 'bg-warn-50 text-warn-700 ring-warn-100',
    danger: 'bg-danger-50 text-danger-700 ring-danger-100',
    info: 'bg-info-50 text-info-700 ring-info-100',
};

export function toneClass(tone) {
    return TONE_CLASSES[tone] ?? TONE_CLASSES.neutral;
}
