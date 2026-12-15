import { api } from '../../../../lib/api';
import { notify } from '../../../../lib/notify';
import * as fmt from '../../../../lib/format';
import { SCHEDULE_PRESETS } from './health-form';

export const SKIP_REASONS = ['Ternak sedang sakit', 'Obat / vaksin habis', 'Petugas tidak datang', 'Ternak sedang bunting'];

/** Ask the shared sheets to complete / skip a task (any list can call these). */
export const openCompleteTask = (task) => window.dispatchEvent(new CustomEvent('health-task:complete', { detail: task }));
export const openSkipTask = (task) => window.dispatchEvent(new CustomEvent('health-task:skip', { detail: task }));
const announceChange = (detail) => window.dispatchEvent(new CustomEvent('health-task:changed', { detail }));

/**
 * Re-open a task (undo of complete / skip).
 */
export async function reopenTask(task, { silent = false } = {}) {
    try {
        const response = await api.patch(`health-records/${task.id}/reopen`);

        if (!silent) {
            notify.success(`"${task.title}" dibuka lagi.`);
        }

        announceChange({ record: response.data, action: 'reopen' });

        return response.data;
    } catch {
        return null;
    }
}

/**
 * "Buka lagi" pressed by hand on a finished or skipped task: ask first, because it changes the
 * history the owner sees. (The "Urungkan" toast buttons call reopenTask directly: they are the undo.)
 */
export async function confirmReopenTask(task) {
    const confirmed = await window.Alpine.store('confirm').ask({
        title: 'Buka lagi jadwal ini?',
        message: 'Jadwal kembali jadi "belum dikerjakan" dan muncul lagi di daftar tugas.',
        confirmText: 'Ya, buka lagi',
        details: [
            { label: 'Jadwal', value: task.title },
            ...(task.animal?.display_name ? [{ label: 'Ternak', value: task.animal.display_name }] : []),
        ],
    });

    return confirmed ? reopenTask(task) : null;
}

/**
 * Undo of "Sudah dikerjakan": re-open the task and remove the follow-up schedule that the
 * completion created (otherwise completing it again would leave two identical schedules).
 */
export async function undoCompletion(task, next = null) {
    const reopened = await reopenTask(task, { silent: true });

    if (!reopened) {
        return null;
    }

    if (next?.id) {
        await api.delete(`health-records/${next.id}`, { silent: true }).catch(() => null);
        announceChange({ action: 'reopen' });
    }

    notify.success(`"${task.title}" dibuka lagi.`);

    return reopened;
}

/**
 * Shared bottom sheets "Sudah dikerjakan" and "Lewati jadwal" (rendered once by
 * <x-records.task-sheets>). Lists listen to `health-task:changed` to refresh.
 */
export function registerTaskSheets(Alpine) {
    if (Alpine.__recordsTaskSheets) {
        return;
    }

    Alpine.__recordsTaskSheets = true;

    Alpine.data('healthTaskSheets', () => ({
        task: null,
        presets: SCHEDULE_PRESETS,
        skipReasons: SKIP_REASONS,
        done: emptyCompletion(),
        skipReason: '',
        errors: {},
        busy: false,
        showDetails: false,

        init() {
            window.addEventListener('health-task:complete', (event) => {
                this.task = event.detail;
                this.done = emptyCompletion();
                this.errors = {};
                this.showDetails = false;
                this.$dispatch('open-modal', 'selesaikan-jadwal');
            });

            window.addEventListener('health-task:skip', (event) => {
                this.task = event.detail;
                this.skipReason = '';
                this.errors = {};
                this.$dispatch('open-modal', 'lewati-jadwal');
            });
        },

        get animalName() {
            return this.task?.animal?.display_name ?? '';
        },

        get dueText() {
            return this.task?.scheduled_for ? `${fmt.formatDateLong(this.task.scheduled_for)} (${fmt.relativeDays(this.task.scheduled_for)})` : '';
        },

        nextIn(offset) {
            const date = fmt.quickDateIso(offset);
            this.done.next_scheduled_for = this.done.next_scheduled_for === date ? '' : date;
        },

        isNext(offset) {
            return this.done.next_scheduled_for === fmt.quickDateIso(offset);
        },

        async submitComplete() {
            if (!this.task || this.busy) {
                return;
            }

            if (this.done.performed_at > fmt.todayIso()) {
                this.errors = { performed_at: 'Tanggal dikerjakan tidak boleh setelah hari ini.' };

                return;
            }

            this.busy = true;
            this.errors = {};
            const task = this.task;
            const body = Object.fromEntries(
                Object.entries({ ...this.done, product_or_dose: this.done.product_or_dose.trim(), vet_name: this.done.vet_name.trim() }).filter(
                    ([, value]) => value !== '' && value !== null,
                ),
            );

            try {
                const response = await api.patch(`health-records/${task.id}/complete`, body);
                this.$dispatch('close-modal', 'selesaikan-jadwal');
                announceChange({ record: response.data, next: response.next, action: 'complete' });
                this.$store.toast.push({
                    message: response.message,
                    tone: 'success',
                    action: { label: 'Urungkan', handler: () => undoCompletion(task, response.next) },
                });
            } catch (error) {
                if (error.isValidation) {
                    this.errors = error.fieldErrors;

                    if (error.fieldErrors.task) {
                        notify.warn(error.fieldErrors.task);
                        this.$dispatch('close-modal', 'selesaikan-jadwal');
                        announceChange({ action: 'stale' });
                    }
                }
            } finally {
                this.busy = false;
            }
        },

        async submitSkip() {
            if (!this.task || this.busy) {
                return;
            }

            if (!this.skipReason.trim()) {
                this.errors = { skip_reason: 'Tulis alasan singkat kenapa jadwal ini dilewati.' };

                return;
            }

            this.busy = true;
            const task = this.task;

            try {
                const response = await api.patch(`health-records/${task.id}/skip`, { skip_reason: this.skipReason.trim() });
                this.$dispatch('close-modal', 'lewati-jadwal');
                announceChange({ record: response.data, action: 'skip' });
                this.$store.toast.push({
                    message: response.message,
                    tone: 'info',
                    action: { label: 'Urungkan', handler: () => reopenTask(task) },
                });
            } catch (error) {
                if (error.isValidation) {
                    this.errors = error.fieldErrors;

                    if (error.fieldErrors.task) {
                        notify.warn(error.fieldErrors.task);
                        this.$dispatch('close-modal', 'lewati-jadwal');
                        announceChange({ action: 'stale' });
                    }
                }
            } finally {
                this.busy = false;
            }
        },
    }));
}

function emptyCompletion() {
    return { performed_at: fmt.todayIso(), product_or_dose: '', vet_name: '', cost: null, next_scheduled_for: '' };
}
