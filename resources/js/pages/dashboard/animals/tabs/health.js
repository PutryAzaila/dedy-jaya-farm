import { api } from '../../../../lib/api';
import * as fmt from '../../../../lib/format';
import { compose, loadErrorMessage, readConfig } from '../../records/shared/compose';
import { categoryIcon, healthFormPart } from '../../records/shared/health-form';
import { confirmReopenTask, openCompleteTask, openSkipTask, registerTaskSheets } from '../../records/shared/task-actions';

/**
 * Animal detail → "Kesehatan & Jadwal" tab (records module): upcoming tasks with
 * "Sudah dikerjakan" / "Lewati", history, record / schedule / edit / delete (+ undo).
 * Loaded by pages/dashboard/animals/show.js via import.meta.glob('./tabs/*.js').
 */
export default function init(Alpine) {
    registerTaskSheets(Alpine);

    if (Alpine.__recordsHealthTab) {
        return;
    }

    Alpine.__recordsHealthTab = true;

    Alpine.data('animalHealthTab', () => {
        const config = readConfig('records-health-tab-config', {});

        return compose(healthFormPart(), {
            animal: { id: config.animalId, display_name: config.displayName },
            canRecord: config.canRecord !== false,
            cannotRecordReason: config.cannotRecordReason ?? null,
            records: [],
            counts: null,
            can: { create: false, update: false, delete: false, complete: false },
            loading: true,
            error: null,
            categoryIcon,

            init() {
                this.load();
                window.addEventListener('health-task:changed', () => this.load());
            },

            healthTarget() {
                return this.animal;
            },

            get openTasks() {
                return this.records.filter((record) => record.is_open);
            },

            get history() {
                return this.records.filter((record) => !record.is_open);
            },

            get isEmpty() {
                return !this.loading && !this.error && this.records.length === 0;
            },

            async load() {
                this.error = null;

                try {
                    const response = await api.get(`animals/${this.animal.id}/health-records`, null, { silent: true });
                    this.records = response.data ?? [];
                    this.counts = response.counts ?? null;
                    this.can = response.can ?? { create: false, update: false, delete: false, complete: false };
                } catch (error) {
                    this.error = loadErrorMessage(error, 'Catatan kesehatan');
                } finally {
                    this.loading = false;
                }
            },

            openCreate(mode = 'done') {
                this.resetHealthForm({ mode });
                this.$dispatch('open-modal', 'form-kesehatan');
            },

            openEdit(record) {
                this.resetHealthForm({ record });
                this.$dispatch('open-modal', 'form-kesehatan');
            },

            async submit() {
                const response = await this.saveHealth();

                if (!response) {
                    return;
                }

                this.$dispatch('close-modal', 'form-kesehatan');
                this.$store.toast.success(response.message);
                await this.load();
            },

            remove(record) {
                return this.deleteHealth(record, () => this.load());
            },

            complete(task) {
                openCompleteTask({ ...task, animal: this.animal });
            },

            skip(task) {
                openSkipTask({ ...task, animal: this.animal });
            },

            reopen(task) {
                return confirmReopenTask(task);
            },

            due(task) {
                return fmt.dueLabel(task.scheduled_for);
            },

            historyText(record) {
                if (record.status.value === 'skipped') {
                    return `Dilewati ${fmt.formatDate(record.skipped_at)}`;
                }

                return fmt.formatDateLong(record.performed_at);
            },
        });
    });
}
