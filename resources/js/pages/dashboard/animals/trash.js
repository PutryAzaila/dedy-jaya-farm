import { api } from '../../../lib/api';
import { notify } from '../../../lib/notify';

/**
 * "Sampah" (data-page="dashboard/animals/trash"): animals moved to trash, with "Pulihkan".
 */
export default function init(Alpine) {
    Alpine.data('animalsTrash', () => ({
        busyId: null,

        async restore(animal, list) {
            const ok = await Alpine.store('confirm').ask({
                title: 'Pulihkan ternak ini?',
                message: `${animal.display_name} (${animal.tag_number}) akan kembali ke daftar ternak.`,
                confirmText: 'Ya, pulihkan',
            });

            if (!ok) {
                return;
            }

            this.busyId = animal.id;

            try {
                const response = await api.post(`animals/${animal.id}/restore`);
                list.remove(animal.id);
                notify.success(response.message);
            } finally {
                this.busyId = null;
            }
        },
    }));
}
