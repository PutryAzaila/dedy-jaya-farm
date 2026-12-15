import { api, latest } from '../../../lib/api';
import { runBulkAction } from '../../../lib/bulk';
import * as fmt from '../../../lib/format';
import { selectable } from '../../../lib/selection';
import { loadErrorMessage } from './shared/compose';
import { categoryIcon } from './shared/health-form';
import { confirmReopenTask, openCompleteTask, openSkipTask, registerTaskSheets } from './shared/task-actions';

const GROUPS = [
    { key: 'overdue', label: 'Terlambat', tone: 'danger', emptyTitle: 'Tidak ada jadwal yang terlambat', emptyText: 'Semua jadwal sudah dikerjakan tepat waktu. Mantap!' },
    { key: 'today', label: 'Hari ini', tone: 'warn', emptyTitle: 'Tidak ada jadwal hari ini', emptyText: 'Hari ini tidak ada vaksin atau perawatan yang harus dikerjakan.' },
    { key: 'week', label: 'Minggu ini', tone: 'info', emptyTitle: 'Minggu ini masih kosong', emptyText: 'Belum ada jadwal untuk 7 hari ke depan.' },
    { key: 'upcoming', label: 'Mendatang', tone: 'neutral', emptyTitle: 'Belum ada jadwal mendatang', emptyText: 'Buat jadwal vaksin atau obat cacing berikutnya supaya tidak lupa.' },
    { key: 'done', label: 'Selesai', tone: 'success', emptyTitle: 'Belum ada yang selesai', emptyText: 'Kegiatan yang selesai atau dilewati dalam 30 hari terakhir muncul di sini.' },
];

/**
 * /dashboard/kesehatan — every vaccine / care task grouped by Terlambat, Hari ini,
 * Minggu ini, Mendatang, Selesai with direct "Sudah dikerjakan" / "Lewati" actions.
 */
export default function init(Alpine) {
    registerTaskSheets(Alpine);

    Alpine.data('healthOverview', () => ({
        ...selectable(),
        bulkPerformedAt: fmt.todayIso(),
        groups: GROUPS,
        group: 'overdue',
        species: '',
        q: '',
        counts: null,
        countsError: false,
        items: [],
        loading: true,
        loadingMore: false,
        error: null,
        next: null,
        total: null,
        fetcher: latest(),
        categoryIcon,

        async init() {
            const params = new URL(window.location.href).searchParams;
            const requested = params.get('kelompok');
            this.species = ['cow', 'goat'].includes(params.get('jenis')) ? params.get('jenis') : '';

            window.addEventListener('health-task:changed', () => this.refresh());

            await this.loadCounts();

            if (GROUPS.some((group) => group.key === requested)) {
                this.group = requested;
            } else if (this.counts) {
                this.group = ['overdue', 'today', 'week', 'upcoming'].find((key) => this.counts[key] > 0) ?? 'overdue';
            }

            await this.load();
        },

        get current() {
            return GROUPS.find((group) => group.key === this.group);
        },

        get isEmpty() {
            return !this.loading && !this.error && this.items.length === 0;
        },

        filters() {
            return { species: this.species, q: this.q.trim() };
        },

        syncUrl() {
            const url = new URL(window.location.href);
            url.searchParams.set('kelompok', this.group);
            this.species ? url.searchParams.set('jenis', this.species) : url.searchParams.delete('jenis');
            window.history.replaceState({}, '', url);
        },

        setGroup(key) {
            if (this.group === key) {
                return;
            }

            this.group = key;
            this.clearSelection();
            this.syncUrl();
            this.load();
        },

        setSpecies(species) {
            this.species = species;
            this.syncUrl();
            this.refresh();
        },

        /** Called by <x-form.search> @search, which already debounces and skips repeated queries. */
        onSearch() {
            this.refresh();
        },

        refresh() {
            this.loadCounts();

            return this.load({ keepItems: true });
        },

        async loadCounts() {
            try {
                const response = await api.get('health-tasks/summary', this.filters(), { silent: true });
                this.counts = response.data;
                this.countsError = false;
            } catch {
                this.countsError = true;
            }
        },

        async load({ keepItems = false } = {}) {
            this.loading = !keepItems || this.items.length === 0;
            this.error = null;

            try {
                const response = await this.fetcher('health-tasks', { group: this.group, ...this.filters() }, { silent: true });
                this.items = response.data ?? [];
                this.next = response.links?.next ?? null;
                this.total = response.meta?.total ?? this.items.length;
                this.keepSelectionWithin(this.openItems());
            } catch (error) {
                if (error.isAbort) {
                    return;
                }

                this.error = loadErrorMessage(error, 'Jadwal');
            } finally {
                this.loading = false;
            }
        },

        async more() {
            if (!this.next || this.loadingMore) {
                return;
            }

            this.loadingMore = true;

            try {
                const response = await api.get(this.next, null, { silent: true });
                this.items = [...this.items, ...(response.data ?? [])];
                this.next = response.links?.next ?? null;
            } catch (error) {
                this.$store.toast.error(loadErrorMessage(error, 'Jadwal'));
            } finally {
                this.loadingMore = false;
            }
        },

        /** Open tasks on screen: the only ones that can be selected for "Tandai selesai". */
        openItems() {
            return this.items.filter((task) => task.is_open);
        },

        openBulkComplete() {
            this.bulkPerformedAt = fmt.todayIso();
            this.$dispatch('open-modal', 'selesai-terpilih');
        },

        async bulkComplete() {
            const count = this.selectedIds.length;
            const chosen = this.selectedItems(this.items);
            const names = chosen.slice(0, 3).map((task) => `${task.title} (${task.animal.tag_number})`).join(', ');
            const rest = chosen.length - Math.min(chosen.length, 3);

            const data = await runBulkAction(Alpine, {
                url: 'health-records/bulk-complete',
                ids: [...this.selectedIds],
                payload: { performed_at: this.bulkPerformedAt || undefined },
                title: `Tandai ${count} jadwal selesai?`,
                message: 'Jadwal pindah ke "Selesai" dengan tanggal dikerjakan di bawah. Jadwal yang sudah selesai atau dilewati akan dilewati.',
                confirmText: 'Ya, tandai selesai',
                details: [
                    { label: 'Tanggal dikerjakan', value: fmt.formatDate(this.bulkPerformedAt) },
                    { label: 'Jadwal', value: names + (rest > 0 ? ` +${rest} lainnya` : '') },
                ],
            });

            if (data) {
                this.$dispatch('close-modal', 'selesai-terpilih');
                this.clearSelection();
                this.refresh();
            }
        },

        countFor(key) {
            return this.counts?.[key] ?? null;
        },

        due(task) {
            return task.is_open ? fmt.dueLabel(task.scheduled_for) : null;
        },

        doneText(task) {
            if (task.status.value === 'skipped') {
                return `Dilewati ${fmt.formatDate(task.skipped_at)}${task.skip_reason ? ` · ${task.skip_reason}` : ''}`;
            }

            return `Dikerjakan ${fmt.formatDate(task.performed_at)}`;
        },

        complete(task) {
            openCompleteTask(task);
        },

        skip(task) {
            openSkipTask(task);
        },

        reopen(task) {
            return confirmReopenTask(task);
        },
    }));
}
