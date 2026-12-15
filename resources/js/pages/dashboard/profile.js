import { api } from '../../lib/api';
import { notify } from '../../lib/notify';
import { failureMessage, initials, isEmail } from '../auth/form-helpers';

/**
 * /dashboard/profil: own profile (GET /api/v1/me, PUT /api/v1/me/profile) and password (PUT /api/v1/me/password).
 */
export default function init(Alpine) {
    Alpine.data('profileForm', () => ({
        me: null,
        form: { name: '', email: '', phone: '' },
        errors: {},
        loading: true,
        loadError: false,
        saving: false,

        init() {
            this.load();
        },

        get initials() {
            return initials(this.form.name || this.me?.name);
        },

        get roleNames() {
            return (this.me?.roles ?? []).map((role) => role.name).join(', ') || '—';
        },

        fill(me) {
            this.me = me;
            this.form = { name: me.name ?? '', email: me.email ?? '', phone: me.phone ?? '' };
        },

        async load() {
            this.loading = true;
            this.loadError = false;

            try {
                const response = await api.get('me', null, { silent: true });
                this.fill(response.data);
            } catch (error) {
                this.loadError = !error.isAbort;
            } finally {
                this.loading = false;
            }
        },

        async save() {
            const errors = {};

            if (!this.form.name.trim()) {
                errors.name = 'Nama wajib diisi.';
            }

            if (!isEmail(this.form.email)) {
                errors.email = 'Email tidak valid. Contoh: nama@email.com';
            }

            this.errors = errors;

            if (Object.keys(errors).length || this.saving) {
                return;
            }

            this.saving = true;

            try {
                const response = await api.put('me/profile', { ...this.form, phone: this.form.phone?.trim() || null }, { silent: true });
                this.fill(response.data);
                Alpine.store('auth').set(response.data);
                notify.success(response.message ?? 'Profil Anda sudah disimpan.');
            } catch (error) {
                if (error.isValidation) {
                    this.errors = error.fieldErrors;
                } else {
                    notify.error(failureMessage(error));
                }
            } finally {
                this.saving = false;
            }
        },
    }));

    Alpine.data('passwordForm', () => ({
        form: { current_password: '', password: '', password_confirmation: '' },
        errors: {},
        saving: false,

        async save() {
            const errors = {};

            if (!this.form.current_password) {
                errors.current_password = 'Kata sandi sekarang wajib diisi.';
            }

            if (this.form.password.length < 8) {
                errors.password = 'Kata sandi baru minimal 8 karakter.';
            } else if (this.form.password !== this.form.password_confirmation) {
                errors.password_confirmation = 'Kata sandi yang diulang belum sama.';
            }

            this.errors = errors;

            if (Object.keys(errors).length || this.saving) {
                return;
            }

            this.saving = true;

            try {
                const response = await api.put('me/password', this.form, { silent: true });
                this.form = { current_password: '', password: '', password_confirmation: '' };
                notify.success(response.message ?? 'Kata sandi Anda sudah diganti.');
            } catch (error) {
                if (error.isValidation) {
                    this.errors = error.fieldErrors;
                } else {
                    notify.error(failureMessage(error));
                }
            } finally {
                this.saving = false;
            }
        },
    }));
}
