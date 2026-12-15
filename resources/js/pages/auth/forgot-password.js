import { api } from '../../lib/api';
import { failureMessage, isEmail } from './form-helpers';
import { notify } from '../../lib/notify';

/**
 * "Lupa kata sandi": POST /api/v1/auth/forgot-password. The answer is the same whether or not
 * the email exists, so the page always shows "Cek email Anda".
 */
export default function init(Alpine) {
    Alpine.data('forgotPasswordForm', () => ({
        form: { email: '' },
        errors: {},
        loading: false,
        sent: false,
        message: '',

        async submit() {
            this.errors = {};

            if (!isEmail(this.form.email)) {
                this.errors.email = this.form.email.trim() ? 'Email tidak valid. Contoh: nama@email.com' : 'Email wajib diisi.';

                return;
            }

            this.loading = true;

            try {
                const response = await api.post('auth/forgot-password', { email: this.form.email.trim() }, { silent: true });
                this.message = response?.message ?? 'Tautan sudah dikirim. Periksa email Anda.';
                this.sent = true;
            } catch (error) {
                if (error.isValidation) {
                    this.errors = error.fieldErrors;
                } else {
                    notify.error(failureMessage(error, 'Gagal mengirim. Periksa sinyal internet lalu coba lagi.'));
                }
            } finally {
                this.loading = false;
            }
        },
    }));
}
