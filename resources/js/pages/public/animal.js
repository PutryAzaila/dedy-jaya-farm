import { api } from '../../lib/api';
import { lineChart } from '../../lib/charts';
import { notify } from '../../lib/notify';

const shortDate = (value) => new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short' }).format(new Date(value));
const kgLabel = (value) => `${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(value)} kg`;

/**
 * Public animal page: lazy weight chart (GET /api/v1/public/animals/{slug}/weights) and the
 * "Ajukan booking" request form (POST /api/v1/booking-requests, BOOKINGS module).
 */
export default function init(Alpine) {
    Alpine.data('publicAnimal', (config) => ({
        chartState: 'loading',
        booking: {
            form: { name: '', whatsapp: '', address: '', message: '' },
            errors: {},
            errorMessage: '',
            sending: false,
            sent: false,
        },

        async loadChart(force = false) {
            if (!config.hasWeights || (this.chartState === 'ready' && !force)) {
                return;
            }

            this.chartState = 'loading';

            try {
                const response = await api.get(config.weightsUrl, null, { silent: true });
                const rows = response?.data ?? [];

                this.chartState = 'ready';
                await this.$nextTick();
                await lineChart(this.$refs.chart, {
                    labels: rows.map((row) => shortDate(row.weighed_at)),
                    values: rows.map((row) => row.weight_kg),
                    label: 'Berat',
                    formatValue: kgLabel,
                });
            } catch {
                this.chartState = 'error';
            }
        },

        validatePhone() {
            const digits = this.booking.form.whatsapp.replace(/\D/g, '');
            const { whatsapp, ...rest } = this.booking.errors;
            this.booking.errors = digits.length > 0 && (digits.length < 9 || !/^(0|62|8)/.test(digits))
                ? { ...rest, whatsapp: 'Nomor belum lengkap. Contoh: 0812 3456 7890.' }
                : rest;
        },

        async submitBooking() {
            const booking = this.booking;
            booking.errors = {};
            booking.errorMessage = '';

            if (!booking.form.name.trim()) {
                booking.errors.name = 'Nama wajib diisi.';
            }

            if (booking.form.whatsapp.replace(/\D/g, '').length < 9) {
                booking.errors.whatsapp = 'Masukkan nomor WhatsApp yang aktif, misalnya 0812 3456 7890.';
            }

            if (!booking.form.address.trim()) {
                booking.errors.address = 'Kota atau kabupaten wajib diisi.';
            }

            if (Object.keys(booking.errors).length) {
                return;
            }

            booking.sending = true;

            try {
                await api.post('booking-requests', { animal_slug: config.slug, ...booking.form }, { silent: true });
                booking.sent = true;
                notify.success(`Permintaan booking untuk ${config.name} terkirim. Kami akan menghubungi Anda lewat WhatsApp.`);
            } catch (error) {
                if (error.isValidation) {
                    booking.errors = Object.fromEntries(Object.entries(error.errors ?? {}).map(([key, messages]) => [key, [].concat(messages)[0]]));
                    booking.errorMessage = booking.errors.animal_slug ?? (Object.keys(booking.errors).length ? '' : error.message);
                } else if (error.status === 429) {
                    booking.errorMessage = 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi, atau hubungi kami lewat WhatsApp.';
                } else if (error.status === 403 || error.status === 404) {
                    booking.errorMessage = 'Booking online sedang tidak tersedia. Silakan hubungi kami lewat WhatsApp.';
                } else if (error.isNetwork || error.isTimeout) {
                    booking.errorMessage = 'Koneksi bermasalah. Periksa sinyal HP Anda lalu coba lagi.';
                } else {
                    booking.errorMessage = 'Maaf, permintaan gagal dikirim. Coba lagi atau hubungi kami lewat WhatsApp.';
                }
            } finally {
                booking.sending = false;
            }
        },
    }));
}
