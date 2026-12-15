import { api } from '../../../lib/api';
import { notify } from '../../../lib/notify';
import { failureMessage, flattenFieldErrors, initials, isEmail, passwordStrength } from '../../../lib/form-helpers';

const blankUser = () => ({ name: '', email: '', phone: '', password: '', password_confirmation: '', role_ids: [] });

/**
 * /dashboard/pengguna: list (infiniteList on GET /api/v1/users), create/edit sheet, password reset,
 * deactivate/activate with confirmation. The list listens to users-filter / users-replace / users-prepend events.
 */
export default function init(Alpine) {
    Alpine.data('usersPage', ({ canManageRoles = false } = {}) => ({
        canManageRoles,
        search: '',
        status: 'active',
        statusChips: [
            { value: 'active', label: 'Aktif' },
            { value: 'inactive', label: 'Nonaktif' },
            { value: '', label: 'Semua' },
        ],
        roleOptions: [],
        rolesLoading: false,
        rolesLoaded: false,
        editing: null,
        userForm: blankUser(),
        userErrors: {},
        passwordTarget: null,
        passwordForm: { password: '', password_confirmation: '' },
        passwordErrors: {},
        saving: false,

        initials,
        passwordStrength,

        applyFilters() {
            this.$dispatch('users-filter', { q: this.search.trim(), status: this.status });
        },

        setStatus(value) {
            this.status = value;
            this.applyFilters();
        },

        resetFilters() {
            this.search = '';
            this.status = 'active';
            this.applyFilters();
        },

        async loadRoles() {
            if (this.rolesLoaded || this.rolesLoading) {
                return;
            }

            this.rolesLoading = true;

            try {
                const response = await api.get('users/role-options', null, { silent: true });
                this.roleOptions = response.data ?? [];
                this.rolesLoaded = true;

                if (!this.editing && this.userForm.role_ids.length === 0) {
                    const worker = this.roleOptions.find((role) => role.slug === 'pekerja');
                    this.userForm.role_ids = worker ? [worker.id] : [];
                }
            } catch {
                notify.error('Daftar peran gagal dimuat. Tutup lalu buka lagi formulir ini.');
            } finally {
                this.rolesLoading = false;
            }
        },

        openCreate() {
            this.editing = null;
            this.userForm = blankUser();
            const worker = this.roleOptions.find((role) => role.slug === 'pekerja');
            this.userForm.role_ids = worker ? [worker.id] : [];
            this.userErrors = {};
            this.loadRoles();
            this.$dispatch('open-modal', 'form-pengguna');
        },

        openEdit(user) {
            this.editing = user;
            this.userForm = { ...blankUser(), name: user.name, email: user.email, phone: user.phone ?? '', role_ids: user.roles.map((role) => role.id) };
            this.userErrors = {};
            this.loadRoles();
            this.$dispatch('open-modal', 'form-pengguna');
        },

        toggleRole(id) {
            this.userForm.role_ids = this.userForm.role_ids.includes(id)
                ? this.userForm.role_ids.filter((roleId) => roleId !== id)
                : [...this.userForm.role_ids, id];
        },

        validateUser() {
            const errors = {};

            if (!this.userForm.name.trim()) {
                errors.name = 'Nama wajib diisi.';
            }

            if (!isEmail(this.userForm.email)) {
                errors.email = this.userForm.email.trim() ? 'Email tidak valid. Contoh: nama@email.com' : 'Email wajib diisi.';
            }

            if (!this.editing) {
                if (this.userForm.password.length < 8) {
                    errors.password = 'Kata sandi minimal 8 karakter.';
                } else if (this.userForm.password !== this.userForm.password_confirmation) {
                    errors.password_confirmation = 'Kata sandi yang diulang belum sama.';
                }
            }

            if (this.userForm.role_ids.length === 0) {
                errors.role_ids = 'Pilih minimal satu peran.';
            }

            this.userErrors = errors;

            return Object.keys(errors).length === 0;
        },

        async saveUser() {
            if (!this.validateUser() || this.saving) {
                return;
            }

            this.saving = true;
            const { name, email, phone, password, password_confirmation, role_ids } = this.userForm;
            const base = { name: name.trim(), email: email.trim(), phone: phone?.trim() || null, role_ids };

            try {
                const response = this.editing
                    ? await api.put(`users/${this.editing.id}`, base, { silent: true })
                    : await api.post('users', { ...base, password, password_confirmation }, { silent: true });

                this.$dispatch(this.editing ? 'users-replace' : 'users-prepend', response.data);
                this.$dispatch('close-modal', 'form-pengguna');
                notify.success(response.message);
            } catch (error) {
                if (error.isValidation) {
                    this.userErrors = flattenFieldErrors(error.fieldErrors);
                } else {
                    notify.error(failureMessage(error));
                }
            } finally {
                this.saving = false;
            }
        },

        openPassword(user) {
            this.passwordTarget = user;
            this.passwordForm = { password: '', password_confirmation: '' };
            this.passwordErrors = {};
            this.$dispatch('open-modal', 'sandi-pengguna');
        },

        async savePassword() {
            const errors = {};

            if (this.passwordForm.password.length < 8) {
                errors.password = 'Kata sandi minimal 8 karakter.';
            } else if (this.passwordForm.password !== this.passwordForm.password_confirmation) {
                errors.password_confirmation = 'Kata sandi yang diulang belum sama.';
            }

            this.passwordErrors = errors;

            if (Object.keys(errors).length || this.saving) {
                return;
            }

            const confirmed = await Alpine.store('confirm').ask({
                title: `Ganti kata sandi ${this.passwordTarget.name}?`,
                message: `Kata sandi lamanya tidak berlaku lagi dan ${this.passwordTarget.name} otomatis keluar dari semua HP. Beri tahu kata sandi barunya setelah ini.`,
                confirmText: 'Ya, ganti kata sandi',
                tone: 'danger',
                details: this.details(this.passwordTarget),
            });

            if (!confirmed) {
                return;
            }

            this.saving = true;

            try {
                const response = await api.put(`users/${this.passwordTarget.id}/password`, this.passwordForm, { silent: true });
                this.$dispatch('close-modal', 'sandi-pengguna');
                notify.success(response.message);
            } catch (error) {
                if (error.isValidation) {
                    this.passwordErrors = error.fieldErrors;
                } else {
                    notify.error(failureMessage(error));
                }
            } finally {
                this.saving = false;
            }
        },

        details(user) {
            return [
                { label: 'Nama', value: user.name },
                { label: 'Email', value: user.email },
                { label: 'Peran', value: user.roles.map((role) => role.name).join(', ') || '—' },
            ];
        },

        async deactivate(user) {
            const confirmed = await Alpine.store('confirm').ask({
                title: `Nonaktifkan akun ${user.name}?`,
                message: `${user.name} langsung keluar dan tidak bisa masuk lagi sampai diaktifkan kembali. Catatan yang sudah ia buat tetap aman.`,
                confirmText: 'Ya, nonaktifkan',
                tone: 'danger',
                details: this.details(user),
            });

            if (confirmed) {
                await this.changeStatus(user, 'deactivate');
            }
        },

        async activate(user) {
            const confirmed = await Alpine.store('confirm').ask({
                title: `Aktifkan lagi akun ${user.name}?`,
                message: `${user.name} bisa masuk lagi dengan email dan kata sandinya.`,
                confirmText: 'Ya, aktifkan',
                details: this.details(user),
            });

            if (confirmed) {
                await this.changeStatus(user, 'activate');
            }
        },

        async changeStatus(user, action) {
            try {
                const response = await api.post(`users/${user.id}/${action}`, {}, { silent: true });
                this.$dispatch('users-replace', response.data);
                notify.success(response.message);
            } catch (error) {
                notify.error(error.isValidation ? Object.values(error.fieldErrors)[0] : failureMessage(error, 'Gagal mengubah status. Coba lagi.'));
            }
        },
    }));
}
