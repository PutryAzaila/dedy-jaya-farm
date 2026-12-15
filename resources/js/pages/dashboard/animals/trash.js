import { api } from '../../../lib/api';
import { runBulkAction } from '../../../lib/bulk';
import { notify } from '../../../lib/notify';
import { selectable } from '../../../lib/selection';

/**
 * "Sampah" (data-page="dashboard/animals/trash"): animals moved to trash, with "Pulihkan"
 * per animal and "Pulihkan terpilih" for the selection (the list is the nested infiniteList).
 */
export default function init(Alpine) {
    Alpine.data('animalsTrash', () => ({
        ...selectable(),
        busyId: null,

        async bulkRestore(list) {
            const chosen = this.selectedItems(list.items);
            const names = chosen.slice(0, 3).map((animal) => animal.tag_number).join(', ');
            const rest = chosen.length - Math.min(chosen.length, 3);

            const data = await runBulkAction(Alpine, {
                url: 'animals/trash/bulk-restore',
                ids: [...this.selectedIds],
                title: `Pulihkan ${this.selectedIds.length} ternak?`,
                message: 'Ternak kembali ke daftar ternak dengan status semula. QR yang dulu terpasang dipasang lagi jika belum dipakai ternak lain.',
                confirmText: 'Ya, pulihkan',
                details: [{ label: 'Ternak', value: names + (rest > 0 ? ` +${rest} lainnya` : '') }],
            });

            if (data) {
                data.processed.forEach((item) => list.remove(item.id));
                this.selectedIds = data.skipped.map((item) => item.id).filter((id) => this.isSelected(id));
            }
        },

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
                this.selectedIds = this.selectedIds.filter((id) => id !== animal.id);
                notify.success(response.message);
            } finally {
                this.busyId = null;
            }
        },
    }));
}
