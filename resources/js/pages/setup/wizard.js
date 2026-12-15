import { api } from '../../lib/api';
import { notify } from '../../lib/notify';
import { failureMessage, isEmail, passwordStrength, whatsappPreview } from '../../lib/form-helpers';

const FIELD_STEPS = {
    farm_name: 1,
    farm_tagline: 1,
    whatsapp: 2,
    address: 2,
    google_maps_url: 2,
    owner_name: 3,
    owner_email: 3,
    owner_phone: 3,
    password: 3,
    password_confirmation: 3,
};

const LAST_STEP = 4;

/**
 * First-run setup wizard (/setup): 1 profil peternakan → 2 kontak & alamat → 3 akun pemilik → 4 periksa & simpan.
 * Everything is sent once (POST /api/v1/setup); server errors jump back to the step that holds the field.
 */
export default function init(Alpine) {
    Alpine.data('setupWizard', ({ defaults = {} } = {}) => ({
        step: 1,
        saving: false,
        done: false,
        doneMessage: '',
        redirect: '/dashboard',
        errors: {},
        passwordStrength,
        form: {
            farm_name: defaults.farm_name ?? '',
            farm_tagline: defaults.farm_tagline ?? '',
            whatsapp: '',
            address: '',
            google_maps_url: '',
            owner_name: '',
            owner_email: '',
            owner_phone: '',
            password: '',
            password_confirmation: '',
        },

        get whatsappCheck() {
            return whatsappPreview(this.form.whatsapp);
        },

        get whatsappTestUrl() {
            return this.whatsappCheck ? `https://wa.me/${this.whatsappCheck.digits}?text=${encodeURIComponent('Halo, ini tes nomor WhatsApp peternakan saya.')}` : null;
        },

        get summary() {
            const dash = '—';

            return [
                { label: 'Nama peternakan', value: this.form.farm_name || dash },
                { label: 'Slogan', value: this.form.farm_tagline || dash },
                { label: 'WhatsApp', value: this.form.whatsapp || dash },
                { label: 'Alamat', value: this.form.address || dash },
                { label: 'Google Maps', value: this.form.google_maps_url ? 'Sudah diisi' : dash },
                { label: 'Nama pemilik', value: this.form.owner_name || dash },
                { label: 'Email pemilik', value: this.form.owner_email || dash },
                { label: 'Nomor HP', value: this.form.owner_phone || dash },
            ];
        },

        validateStep(step) {
            const errors = {};
            const digits = this.form.whatsapp.replace(/\D/g, '');

            if (step === 1 && !this.form.farm_name.trim()) {
                errors.farm_name = 'Nama peternakan wajib diisi.';
            }

            if (step === 2) {
                if (!digits) {
                    errors.whatsapp = 'Nomor WhatsApp wajib diisi. Pembeli akan menghubungi nomor ini.';
                } else if (digits.length < 9 || digits.length > 15) {
                    errors.whatsapp = 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.';
                }

                if (this.form.google_maps_url && !/^https?:\/\//i.test(this.form.google_maps_url.trim())) {
                    errors.google_maps_url = 'Link Google Maps harus diawali https://';
                }
            }

            if (step === 3) {
                if (!this.form.owner_name.trim()) {
                    errors.owner_name = 'Nama pemilik wajib diisi.';
                }

                if (!isEmail(this.form.owner_email)) {
                    errors.owner_email = this.form.owner_email.trim() ? 'Email pemilik tidak valid.' : 'Email pemilik wajib diisi.';
                }

                if (this.form.password.length < 8) {
                    errors.password = 'Kata sandi minimal 8 karakter.';
                } else if (this.form.password !== this.form.password_confirmation) {
                    errors.password_confirmation = 'Kata sandi yang diulang belum sama.';
                }
            }

            this.errors = errors;

            return Object.keys(errors).length === 0;
        },

        go(step) {
            this.step = Math.min(Math.max(step, 1), LAST_STEP);
            this.$nextTick(() => {
                this.$root.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
                const first = this.$root.querySelector(`section:nth-of-type(${this.step}) input, section:nth-of-type(${this.step}) textarea`);
                first?.focus({ preventScroll: true });
            });
        },

        back() {
            this.errors = {};
            this.go(this.step - 1);
        },

        next() {
            if (this.step < LAST_STEP) {
                if (this.validateStep(this.step)) {
                    this.go(this.step + 1);
                }

                return;
            }

            this.save();
        },

        async save() {
            if (this.saving) {
                return;
            }

            this.saving = true;

            try {
                const payload = Object.fromEntries(Object.entries(this.form).map(([key, value]) => [key, typeof value === 'string' && value.trim() === '' ? null : value]));
                const response = await api.post('setup', payload, { silent: true });
                this.doneMessage = response?.message ?? 'Peternakan sudah siap dipakai.';
                this.redirect = response?.redirect ?? '/dashboard';
                this.done = true;
                this.form.password = '';
                this.form.password_confirmation = '';
            } catch (error) {
                if (error.status === 404) {
                    notify.info('Peternakan sudah disiapkan. Silakan masuk.');
                    window.location.assign('/dashboard/masuk');

                    return;
                }

                if (error.isValidation) {
                    this.errors = error.fieldErrors;
                    const steps = Object.keys(error.fieldErrors).map((field) => FIELD_STEPS[field]).filter(Boolean);

                    if (steps.length) {
                        this.go(Math.min(...steps));
                    }

                    notify.error(error.fieldErrors.setup ?? 'Ada isian yang perlu diperbaiki. Lihat tulisan merah.');
                } else {
                    notify.error(failureMessage(error));
                }
            } finally {
                this.saving = false;
            }
        },
    }));
}
