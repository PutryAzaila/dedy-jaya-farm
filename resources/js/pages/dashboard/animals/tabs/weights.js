import { api } from '../../../../lib/api';
import * as fmt from '../../../../lib/format';
import { lineChart } from '../../../../lib/charts';
import { compose, loadErrorMessage, readConfig } from '../../records/shared/compose';
import { changeLabel, weightFormPart } from '../../records/shared/weight-form';

/**
 * Animal detail → "Timbang" tab (records module): progress tiles, weight chart,
 * history with change badges, record / correct / delete (+ undo) in a bottom sheet.
 * Loaded by pages/dashboard/animals/show.js via import.meta.glob('./tabs/*.js').
 */
export default function init(Alpine, ctx = {}) {
    if (Alpine.__recordsWeightsTab) {
        return;
    }

    Alpine.__recordsWeightsTab = true;

    Alpine.data('animalWeightsTab', () => {
        const config = readConfig('records-weights-config', {});

        return compose(weightFormPart(), {
            animal: {
                id: config.animalId,
                display_name: config.displayName,
                max_weight_kg: config.maxWeightKg,
                current_weight_kg: null,
                last_weighed_at: null,
            },
            canRecord: config.canRecord !== false,
            cannotRecordReason: config.cannotRecordReason ?? null,
            records: [],
            summary: null,
            can: { create: false, update: false, delete: false },
            loading: true,
            error: null,
            chartPending: true,
            changeLabel,

            init() {
                this.load();
            },

            weighTarget() {
                return this.animal;
            },

            get isEmpty() {
                return !this.loading && !this.error && this.records.length === 0;
            },

            get isStale() {
                return this.summary?.days_since_last_weighing !== null && this.summary?.days_since_last_weighing > 30;
            },

            async load() {
                this.error = null;

                try {
                    const response = await api.get(`animals/${this.animal.id}/weights`, null, { silent: true });
                    this.records = response.data ?? [];
                    this.summary = response.summary ?? null;
                    this.can = response.can ?? { create: false, update: false, delete: false };
                    this.animal.current_weight_kg = this.summary?.latest?.weight_kg ?? null;
                    this.animal.last_weighed_at = this.summary?.latest?.weighed_at ?? null;
                    this.chartPending = true;
                    this.$nextTick(() => this.renderChart());
                } catch (error) {
                    this.error = loadErrorMessage(error, 'Riwayat timbang');
                } finally {
                    this.loading = false;
                }
            },

            async renderChart() {
                const canvas = this.$refs.weightChart;

                if (!canvas || this.records.length < 2 || canvas.offsetParent === null) {
                    return;
                }

                const points = [...this.records].reverse();
                this.chartPending = false;
                await lineChart(canvas, {
                    labels: points.map((record) => fmt.formatDate(record.weighed_at)),
                    values: points.map((record) => record.weight_kg),
                    label: 'Bobot',
                    unit: 'kg',
                });
            },

            openCreate() {
                this.resetWeightForm();
                this.$dispatch('open-modal', 'form-timbang');
            },

            openEdit(record) {
                this.resetWeightForm(record);
                this.$dispatch('open-modal', 'form-timbang');
            },

            async submit() {
                const response = await this.saveWeight();

                if (!response) {
                    return;
                }

                this.$dispatch('close-modal', 'form-timbang');
                this.$store.toast.success(response.message);
                await this.load();
                ctx.reload?.();
            },

            remove(record) {
                return this.deleteWeight(record, async () => {
                    await this.load();
                    ctx.reload?.();
                });
            },

            kg: fmt.kg,
            date: fmt.formatDateLong,
        });
    });
}
