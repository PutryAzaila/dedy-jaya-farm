import { api } from '../../../lib/api';
import { notify } from '../../../lib/notify';
import * as fmt from '../../../lib/format';

/**
 * Booking & sale action sheets shared by /dashboard/penjualan and the animal "Booking & Jual" tab.
 *
 * Open from anywhere:  $dispatch('sales-action', { action: 'book', animal, ... })
 *   actions: new-sale {} (pick an animal, then continues as sell) · book {animal} · sell {animal, booking?} · edit-booking {booking} · cancel-booking {booking}
 *            confirm-request {request} · reject-request {request} · correct-sale {sale} · receipt {receipt, title}
 * After a successful change it dispatches window event 'sales-changed' { action, data } so lists can refresh.
 * Markup: resources/views/pages/dashboard/sales/partials/action-sheets.blade.php
 */

const SHEETS = {
    'new-sale': 'sales-new-sale',
    book: 'sales-book',
    sell: 'sales-sell',
    'edit-booking': 'sales-edit-booking',
    'cancel-booking': 'sales-cancel-booking',
    'confirm-request': 'sales-confirm-request',
    'reject-request': 'sales-reject-request',
    'correct-sale': 'sales-correct-sale',
    receipt: 'sales-receipt',
};

export const CANCEL_REASONS = ['Pembeli tidak jadi membeli', 'Pelunasan tidak dibayar', 'Salah input'];
export const REJECT_REASONS = ['Ternak sudah dipesan orang lain', 'Pembeli tidak bisa dihubungi', 'Harga belum cocok'];

export function registerSalesActions(Alpine) {
    /** $sales.toneClass(tone), $sales.deadline(booking) inside list templates. */
    Alpine.magic('sales', () => ({ toneClass, deadline: bookingDeadline }));

    Alpine.data('salesActions', ({ defaultExpiryDays = 7 } = {}) => ({
        active: null,
        step: 'form',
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
        cancelReasons: CANCEL_REASONS,
        rejectReasons: REJECT_REASONS,

        get todayIso() {
            return fmt.todayIso();
        },

        get expiryLabel() {
            if (this.noDeadline || !this.form.expires_at) {
                return 'Tanpa batas waktu';
            }

            const days = fmt.daysFromToday(this.form.expires_at);

            return `${fmt.formatDateLong(this.form.expires_at, { withDay: true })} (${days === 0 ? 'hari ini' : `${days} hari lagi`})`;
        },

        get remainingAmount() {
            const downPayment = this.booking && !this.useOtherBuyer ? this.booking.down_payment : 0;

            return Math.max(0, (Number(this.form.sale_amount) || 0) - (downPayment || 0));
        },

        start(detail = {}) {
            const sheet = SHEETS[detail.action];

            if (!sheet) {
                return;
            }

            this.reset();
            this.animal = detail.animal ?? detail.booking?.animal ?? detail.request?.animal ?? detail.sale?.animal ?? null;
            this.booking = detail.booking ?? null;
            this.request = detail.request ?? null;
            this.sale = detail.sale ?? null;
            this.receipt = detail.receipt ?? null;
            this.receiptTitle = detail.title ?? 'Kirim ke pembeli';
            this.receiptNote = detail.note ?? '';
            this.form = this.initialForm(detail.action);
            this.active = detail.action;
            // Window events: the element that started the action may sit in a sheet that has just closed (x-if removed it).
            window.dispatchEvent(new CustomEvent('open-modal', { detail: sheet }));
        },

        reset() {
            this.step = 'form';
            this.saving = false;
            this.errors = {};
            this.generalError = null;
            this.useOtherBuyer = false;
            this.noDeadline = false;
            this.picking = false;
            this.pickError = null;
        },

        closeSheet() {
            if (this.active) {
                window.dispatchEvent(new CustomEvent('close-modal', { detail: SHEETS[this.active] }));
            }
        },

        onClosed(event) {
            if (Object.values(SHEETS).includes(event.detail?.name) && SHEETS[this.active] === event.detail.name) {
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
                    return { reason: '' };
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

        pickReason(reason) {
            this.form.reason = reason;
            this.errors.reason = null;
        },

        /** Client-side checks before the review step (server validates again). */
        validate() {
            const errors = {};
            const needsBuyer = this.active === 'book' || (this.active === 'sell' && (!this.booking || this.useOtherBuyer));

            if (needsBuyer) {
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

            if (['cancel-booking', 'reject-request', 'correct-sale'].includes(this.active) && !String(this.form.reason ?? '').trim()) {
                errors.reason = 'Alasan wajib diisi.';
            }

            this.errors = errors;

            return Object.keys(errors).length === 0;
        },

        review() {
            if (this.validate()) {
                this.step = 'review';
            }
        },

        backToForm() {
            this.step = 'form';
        },

        payload() {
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

                    if (!this.booking || this.useOtherBuyer) {
                        Object.assign(body, {
                            buyer_name: clean(this.form.buyer_name),
                            buyer_whatsapp: clean(this.form.buyer_whatsapp),
                            buyer_address: clean(this.form.buyer_address),
                        });
                    }

                    return body;
                }
                case 'edit-booking':
                    return { down_payment: Number(this.form.down_payment) || null, expires_at: expiry, note: clean(this.form.note) };
                case 'confirm-request':
                    return { down_payment: Number(this.form.down_payment) || null, expires_at: expiry, note: clean(this.form.note) };
                default:
                    return { reason: clean(this.form.reason) };
            }
        },

        endpoint() {
            switch (this.active) {
                case 'book':
                    return ['post', `animals/${this.animal.id}/bookings`];
                case 'sell':
                    return ['post', `animals/${this.animal.id}/sale`];
                case 'edit-booking':
                    return ['patch', `bookings/${this.booking.id}`];
                case 'cancel-booking':
                    return ['post', `bookings/${this.booking.id}/cancel`];
                case 'confirm-request':
                    return ['post', `booking-requests/${this.request.id}/confirm`];
                case 'reject-request':
                    return ['post', `booking-requests/${this.request.id}/reject`];
                case 'correct-sale':
                    return ['post', `sales/${this.sale.id}/correction`];
                default:
                    return [null, null];
            }
        },

        async submit() {
            if (this.saving || !this.validate()) {
                if (!this.saving) {
                    this.step = 'form';
                }

                return;
            }

            const [method, path] = this.endpoint();
            const action = this.active;
            this.saving = true;
            this.generalError = null;

            try {
                const response = await api[method](path, this.payload());
                notify.success(response?.message ?? 'Tersimpan.');
                window.dispatchEvent(new CustomEvent('sales-changed', { detail: { action, data: response?.data ?? null } }));
                this.closeSheet();

                const receipt = response?.data?.receipt;

                if (receipt && ['book', 'sell', 'confirm-request'].includes(action)) {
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
                    const fieldKeys = ['buyer_name', 'buyer_whatsapp', 'buyer_address', 'down_payment', 'expires_at', 'note', 'sale_amount', 'sold_at', 'reason'];
                    const general = Object.entries(this.errors).find(([key]) => !fieldKeys.includes(key));
                    this.generalError = general ? general[1] : null;
                    this.step = general ? this.step : 'form';
                } else if (!error.isAbort) {
                    this.generalError = failureMessage(error);
                }
            } finally {
                this.saving = false;
            }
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
