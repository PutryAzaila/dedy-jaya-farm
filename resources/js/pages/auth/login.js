import { api } from '../../lib/api';
import { failureMessage, isEmail } from '../../lib/form-helpers';

/**
 * Login page (/dashboard/masuk): POST /api/v1/auth/login, then go to the page the user wanted.
 */
export default function init(Alpine) {
    Alpine.data('loginForm', ({ redirect = '' } = {}) => ({
        form: { email: '', password: '', remember: false },
        errors: {},
        formError: null,
        loading: false,

        init() {
            this.$nextTick(() => this.$refs.email?.focus());
        },

        validate() {
            const errors = {};

            if (!this.form.email.trim()) {
                errors.email = 'Email wajib diisi.';
            } else if (!isEmail(this.form.email)) {
                errors.email = 'Email tidak valid. Contoh: nama@email.com';
            }

            if (!this.form.password) {
                errors.password = 'Kata sandi wajib diisi.';
            }

            this.errors = errors;

            return Object.keys(errors).length === 0;
        },

        async submit() {
            this.formError = null;

            if (!this.validate() || this.loading) {
                return;
            }

            this.loading = true;

            try {
                const response = await api.post('auth/login', { ...this.form, email: this.form.email.trim(), redirect: redirect || null }, { silent: true });
                window.location.assign(response?.redirect || '/dashboard');
            } catch (error) {
                this.loading = false;

                if (error.isValidation) {
                    this.errors = error.fieldErrors;
                    this.form.password = '';
                } else {
                    this.formError = failureMessage(error, 'Gagal masuk. Periksa sinyal internet lalu coba lagi.');
                }
            }
        },
    }));
}
