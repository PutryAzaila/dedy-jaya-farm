import { api } from '../../../lib/api';
import { notify } from '../../../lib/notify';
import { failureMessage, flattenFieldErrors } from '../../../lib/form-helpers';

/** Every role needs these to open the dashboard at all; pre-ticked for a new role (when grantable). */
const BASIC_PERMISSIONS = ['dashboard:home:view', 'dashboard:profile:view', 'dashboard:profile:update'];

const blankRole = (permissions = []) => ({ name: '', description: '', permissions });

/**
 * /dashboard/peran: role cards (GET /api/v1/roles), grouped permission checklist (GET /api/v1/permissions),
 * grouped per area and feature (labels from App\Enums\PermissionKey) with "Pilih semua" per group and overall,
 * create/edit sheet and delete with confirmation. Permissions the editor does not hold are shown disabled.
 */
export default function init(Alpine) {
    Alpine.data('rolesPage', () => ({
        roles: [],
        permissionGroups: [],
        loading: true,
        loadError: false,
        permissionsLoading: true,
        editing: null,
        form: blankRole(),
        errors: {},
        saving: false,

        init() {
            this.load();
        },

        /** Feature groups bundled per area: [{ area, label, groups: [...] }]. */
        get permissionAreas() {
            return this.permissionGroups.reduce((areas, group) => {
                const area = areas.find((item) => item.area === group.area);

                if (area) {
                    area.groups.push(group);
                } else {
                    areas.push({ area: group.area, label: group.area_label, groups: [group] });
                }

                return areas;
            }, []);
        },

        get grantableSlugs() {
            return this.permissionGroups.flatMap((group) => group.permissions.filter((permission) => permission.grantable).map((permission) => permission.slug));
        },

        get allChecked() {
            return this.grantableSlugs.length > 0 && this.grantableSlugs.every((slug) => this.form.permissions.includes(slug));
        },

        toggleAll() {
            const grantable = this.grantableSlugs;

            this.form.permissions = this.allChecked
                ? this.form.permissions.filter((slug) => !grantable.includes(slug))
                : [...new Set([...this.form.permissions, ...grantable])];
        },

        groupCheckedCount(group) {
            return group.permissions.filter((permission) => this.form.permissions.includes(permission.slug)).length;
        },

        get totalPermissions() {
            return this.permissionGroups.reduce((sum, group) => sum + group.permissions.length, 0) || '—';
        },

        async load() {
            this.loading = true;
            this.loadError = false;
            this.permissionsLoading = true;

            try {
                const [roles, permissions] = await Promise.all([
                    api.get('roles', null, { silent: true }),
                    api.get('permissions', null, { silent: true }),
                ]);
                this.roles = roles.data ?? [];
                this.permissionGroups = permissions.data ?? [];
            } catch (error) {
                this.loadError = !error.isAbort;
            } finally {
                this.loading = false;
                this.permissionsLoading = false;
            }
        },

        openCreate() {
            this.editing = null;
            this.form = blankRole(BASIC_PERMISSIONS.filter((slug) => this.grantableSlugs.includes(slug)));
            this.errors = {};
            this.$dispatch('open-modal', 'form-peran');
        },

        openEdit(role) {
            this.editing = role;
            this.form = { name: role.name, description: role.description ?? '', permissions: [...role.permissions] };
            this.errors = {};
            this.$dispatch('open-modal', 'form-peran');
        },

        togglePermission(slug) {
            this.form.permissions = this.form.permissions.includes(slug)
                ? this.form.permissions.filter((item) => item !== slug)
                : [...this.form.permissions, slug];
        },

        groupFullyChecked(group) {
            return group.permissions.filter((permission) => permission.grantable).every((permission) => this.form.permissions.includes(permission.slug));
        },

        toggleGroup(group) {
            const grantable = group.permissions.filter((permission) => permission.grantable).map((permission) => permission.slug);

            this.form.permissions = this.groupFullyChecked(group)
                ? this.form.permissions.filter((slug) => !grantable.includes(slug))
                : [...new Set([...this.form.permissions, ...grantable])];
        },

        async save() {
            this.errors = {};

            if (!this.form.name.trim()) {
                this.errors = { name: 'Nama peran wajib diisi.' };

                return;
            }

            if (this.saving) {
                return;
            }

            this.saving = true;
            const body = { name: this.form.name.trim(), description: this.form.description?.trim() || null, permissions: this.form.permissions };

            try {
                const response = this.editing
                    ? await api.put(`roles/${this.editing.id}`, body, { silent: true })
                    : await api.post('roles', body, { silent: true });

                if (this.editing) {
                    this.roles = this.roles.map((role) => (role.id === response.data.id ? response.data : role));
                } else {
                    this.roles = [...this.roles, response.data];
                }

                this.$dispatch('close-modal', 'form-peran');
                notify.success(response.message);
            } catch (error) {
                if (error.isValidation) {
                    this.errors = flattenFieldErrors(error.fieldErrors);
                } else {
                    notify.error(failureMessage(error));
                }
            } finally {
                this.saving = false;
            }
        },

        async remove(role) {
            if (role.users_count > 0) {
                notify.warn(`Peran ${role.name} masih dipakai oleh ${role.users_count} pengguna. Pindahkan mereka ke peran lain dulu di halaman Pengguna.`);

                return;
            }

            const confirmed = await Alpine.store('confirm').ask({
                title: `Hapus peran ${role.name}?`,
                message: 'Peran ini tidak dipakai siapa pun. Setelah dihapus tidak bisa dikembalikan, tapi Anda bisa membuatnya lagi.',
                confirmText: 'Ya, hapus peran',
                tone: 'danger',
                details: [
                    { label: 'Peran', value: role.name },
                    { label: 'Hak akses', value: `${role.permissions.length}` },
                ],
            });

            if (!confirmed) {
                return;
            }

            try {
                const response = await api.delete(`roles/${role.id}`, { silent: true });
                this.roles = this.roles.filter((item) => item.id !== role.id);
                notify.success(response.message);
            } catch (error) {
                notify.error(error.isValidation ? Object.values(error.fieldErrors)[0] : failureMessage(error, 'Gagal menghapus. Coba lagi.'));
            }
        },
    }));
}
