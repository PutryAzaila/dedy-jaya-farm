import { api } from '../../lib/api';
import { failureMessage, passwordStrength } from './form-helpers';

/**
 * "Buat kata sandi baru" (link from the email): POST /api/v1/auth/reset-password, then back to login.
 */
export default function init(Alpine) {
    Alpine.data('resetPasswordForm', ({ token, email = '' }) => ({
        form: { token, email, password: '', password_confirmation: '' },
        errors: {},
        passwordStrength,
        formError: null,
        loading: false,

        validate() {
            const errors = {};

            if (!this.form.email.trim()) {
                errors.email = 'Email wajib diisi.';
            }

            if (this.form.password.length < 8) {
                errors.password = 'Kata sandi minimal 8 karakter.';
            } else if (this.form.password !== this.form.password_confirmation) {
                errors.password_confirmation = 'Kata sandi yang diulang belum sama.';
            }

            this.errors = errors;

            return Object.keys(errors).length === 0;
        },

        async submit() {
            this.formError = null;

            if (!this.validate()) {
                return;
            }

            this.loading = true;

            try {
                await api.post('auth/reset-password', { ...this.form, email: this.form.email.trim() }, { silent: true });
                window.location.assign('/dashboard/masuk?sandi=baru');
            } catch (error) {
                this.loading = false;

                if (error.isValidation) {
                    // The token error comes back on "email": show it prominently with a "new link" button.
                    if (error.fieldErrors.email && !error.fieldErrors.password) {
                        this.formError = error.fieldErrors.email;
                    } else {
                        this.errors = error.fieldErrors;
                    }
                } else {
                    this.formError = failureMessage(error);
                }
            }
        },
    }));
}
