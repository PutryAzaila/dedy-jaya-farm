import { compose, prefersReducedMotion, readConfig } from './shared/compose';
import { pickerPart } from './shared/picker';
import { changeLabel, weightFormPart } from './shared/weight-form';
import { api } from '../../../lib/api';
import { notify } from '../../../lib/notify';

/**
 * /dashboard/catat/timbang — pick an animal (search / QR), type the weight, save,
 * then "Timbang ternak berikutnya" for fast bulk weighing.
 */
export default function init(Alpine) {
    Alpine.data('weighPage', () => {
        const config = readConfig('records-weigh-config', { preselectId: null });

        return compose(pickerPart(config), weightFormPart(), {
            saved: [],
            justSaved: null,
            changeLabel,

            init() {
                this.pickerInit();
            },

            weighTarget() {
                return this.selected;
            },

            onAnimalPicked() {
                this.justSaved = null;
                this.resetWeightForm();
                this.$nextTick(() => document.getElementById('timbang-bobot')?.focus({ preventScroll: true }));
            },

            async submit() {
                const animal = this.selected;
                const response = await this.saveWeight();

                if (!response) {
                    this.$nextTick(() => document.querySelector('[aria-invalid="true"]')?.focus());

                    return;
                }

                const record = response.data;
                const updated = {
                    ...animal,
                    current_weight_kg: record.weight_kg,
                    last_weighed_at: record.weighed_at,
                    days_since_weighed: 0,
                };
                this.pickerReplace(updated);
                this.saved = [{ animal: updated, record }, ...this.saved];
                this.justSaved = { animal: updated, record, change: changeLabel(record.change_kg) };
                navigator.vibrate?.(40);

                this.$store.toast.push({
                    message: response.message,
                    tone: 'success',
                    action: { label: 'Urungkan', handler: () => this.undo(record) },
                });
            },

            async undo(record) {
                try {
                    await api.delete(`weights/${record.id}`);
                    this.saved = this.saved.filter((entry) => entry.record.id !== record.id);
                    notify.info('Catatan timbang dibatalkan.');

                    if (this.justSaved?.record.id === record.id) {
                        this.justSaved = null;
                    }

                    this.pickerLoad();
                } catch {
                    // api client already showed the error
                }
            },

            weighNext() {
                this.justSaved = null;
                this.selected = null;
                this.picker.q = '';
                this.pickerLoad();
                window.scrollTo({ top: 0, behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
                this.$nextTick(() => document.getElementById('cari-ternak-catat')?.focus({ preventScroll: true }));
            },

            weighAgainSame() {
                this.justSaved = null;
                this.resetWeightForm();
            },
        });
    });
}
