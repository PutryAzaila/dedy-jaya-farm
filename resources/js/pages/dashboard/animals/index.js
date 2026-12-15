import { api, latest } from '../../../lib/api';
import { runBulkAction } from '../../../lib/bulk';
import { notify } from '../../../lib/notify';
import { BULK_LIMIT, selectable } from '../../../lib/selection';
import { showFlash, toneClass } from './shared';

const STATUS_KEYS = ['active', 'available', 'booked', 'sold', 'archived', 'all'];
const SPECIES_KEYS = ['', 'cow', 'goat'];
const SORT_KEYS = ['terbaru', 'lama_belum_ditimbang', 'nomor'];
const SORTABLE_COLUMNS = ['tag_number', 'name', 'breed', 'weight', 'age', 'price', 'arrived_at', 'status'];
const STALE_DAYS = 30;

/** "DJF-1, DJF-2, DJF-3 +4 lainnya" for the confirmation dialog. */
function tagList(animals) {
    const tags = animals.slice(0, 3).map((animal) => animal.tag_number);
    const rest = animals.length - tags.length;

    return tags.join(', ') + (rest > 0 ? ` +${rest} lainnya` : '');
}

/**
 * Dashboard "Ternak" list (data-page="dashboard/animals/index").
 * Filters (q, species, status) live in the URL so Back / refresh keep them.
 * Bulk actions: select animals (checkboxes, "Pilih semua di halaman ini"), then use the sticky bar.
 */
export default function init(Alpine) {
    Alpine.data('animalsIndex', () => ({
        ...selectable(),
        q: '',
        species: '',
        status: 'active',
        sort: 'terbaru',
        sortColumn: null,
        sortDirection: 'asc',
        items: [],
        counts: null,
        total: null,
        nextUrl: null,
        initialLoading: true,
        loadingMore: false,
        error: null,
        fetcher: latest(),
        requestId: 0,

        init() {
            const params = new URLSearchParams(window.location.search);
            this.q = (params.get('q') ?? '').slice(0, 100);
            this.species = SPECIES_KEYS.includes(params.get('species') ?? '') ? (params.get('species') ?? '') : '';
            this.status = STATUS_KEYS.includes(params.get('status')) ? params.get('status') : 'active';
            this.sort = SORT_KEYS.includes(params.get('sort')) ? params.get('sort') : 'terbaru';

            const column = params.get('sort_by');
            this.sortColumn = SORTABLE_COLUMNS.includes(column) ? column : null;
            this.sortDirection = params.get('sort_dir') === 'desc' ? 'desc' : 'asc';

            this.load();
            showFlash(Alpine, api, () => this.load());
            this.$watch('selectionCapped', (capped) => capped && notify.warn(`Paling banyak ${BULK_LIMIT} ternak sekaligus.`));
        },

        get hasMore() {
            return this.nextUrl !== null;
        },
        get isFiltered() {
            return this.q.trim() !== '' || this.species !== '' || this.status !== 'active' || this.sort !== 'terbaru' || this.sortColumn !== null;
        },
        get farmIsEmpty() {
            return !this.initialLoading && !this.error && this.counts !== null && this.counts.all === 0 && this.q.trim() === '' && this.species === '';
        },
        get noMatches() {
            return !this.initialLoading && !this.error && this.items.length === 0 && !this.farmIsEmpty;
        },
        get resultLabel() {
            if (this.total === null) {
                return '';
            }

            return this.total === 0 ? 'Tidak ada ternak' : `${this.total} ternak`;
        },

        count(key) {
            return this.counts?.[key] ?? null;
        },

        query() {
            return {
                q: this.q.trim() || undefined,
                species: this.species || undefined,
                status: this.status,
                sort: this.sort === 'terbaru' || this.sortColumn ? undefined : this.sort,
                sort_by: this.sortColumn || undefined,
                sort_dir: this.sortColumn && this.sortDirection === 'desc' ? 'desc' : undefined,
            };
        },

        syncUrl() {
            const url = new URL(window.location.href);
            const query = this.query();
            ['q', 'species', 'status', 'sort', 'sort_by', 'sort_dir'].forEach((key) => url.searchParams.delete(key));

            if (query.q) url.searchParams.set('q', query.q);
            if (query.species) url.searchParams.set('species', query.species);
            if (query.status !== 'active') url.searchParams.set('status', query.status);
            if (query.sort) url.searchParams.set('sort', query.sort);
            if (query.sort_by) url.searchParams.set('sort_by', query.sort_by);
            if (query.sort_dir) url.searchParams.set('sort_dir', query.sort_dir);

            window.history.replaceState(window.history.state, '', url);
        },

        clearSearch() {
            this.q = '';
            this.load();
            this.$nextTick(() => this.$refs.search?.focus());
        },

        setSpecies(value) {
            this.species = value;
            this.load();
        },

        setStatus(value) {
            this.status = value;
            this.load();
        },

        /** Click on a column header: first click ascending, next click descending, and so on. */
        sortBy(column) {
            if (!SORTABLE_COLUMNS.includes(column)) {
                return;
            }

            this.sortDirection = this.sortColumn === column && this.sortDirection === 'asc' ? 'desc' : 'asc';
            this.sortColumn = column;
            this.sort = 'terbaru';
            this.load();
        },

        ariaSort(column) {
            if (this.sortColumn !== column) {
                return 'none';
            }

            return this.sortDirection === 'asc' ? 'ascending' : 'descending';
        },

        sortIcon(column) {
            if (this.sortColumn !== column) {
                return '↕';
            }

            return this.sortDirection === 'asc' ? '▲' : '▼';
        },

        resetFilters() {
            this.q = '';
            this.species = '';
            this.status = 'active';
            this.sort = 'terbaru';
            this.sortColumn = null;
            this.sortDirection = 'asc';
            this.load();
        },

        async load() {
            this.clearSelection();
            this.syncUrl();
            this.initialLoading = true;
            this.error = null;
            this.items = [];
            this.nextUrl = null;

            await this.fetchPage('animals', this.query(), true);
        },

        async more() {
            if (!this.hasMore || this.loadingMore || this.initialLoading) {
                return;
            }

            this.loadingMore = true;
            await this.fetchPage(this.nextUrl, null, false);
        },

        retry() {
            return this.items.length ? this.more() : this.load();
        },

        async fetchPage(target, query, replace) {
            this.error = null;
            const token = ++this.requestId;

            try {
                const response = await this.fetcher(target, query, { silent: true });

                if (token !== this.requestId) {
                    return;
                }

                const rows = response?.data ?? [];
                this.items = replace ? rows : [...this.items, ...rows];
                this.total = response?.meta?.total ?? this.total;
                this.counts = response?.meta?.status_counts ?? this.counts;
                this.nextUrl = response?.links?.next ?? null;
            } catch (error) {
                if (error.isAbort || token !== this.requestId) {
                    return;
                }

                this.error = error.isNetwork || error.isTimeout
                    ? 'Koneksi bermasalah. Periksa sinyal lalu coba lagi.'
                    : 'Daftar ternak gagal dimuat.';
            }

            this.initialLoading = false;
            this.loadingMore = false;
        },

        toneClass,

        selectionDetails() {
            return [{ label: 'Ternak', value: tagList(this.selectedItems(this.items)) }];
        },

        async bulkPublish(isPublished) {
            const count = this.selectedIds.length;
            const data = await runBulkAction(Alpine, {
                url: 'animals/bulk/publish',
                ids: [...this.selectedIds],
                payload: { is_published: isPublished },
                title: isPublished ? `Tampilkan ${count} ternak di website?` : `Sembunyikan ${count} ternak dari website?`,
                message: isPublished
                    ? 'Ternak yang dipilih akan muncul lagi di katalog website (kecuali yang diarsipkan). Ternak yang sudah tampil dilewati.'
                    : 'Ternak yang dipilih tidak muncul di katalog dan halamannya tidak bisa dibuka pembeli. Data di dasbor tetap aman.',
                confirmText: isPublished ? 'Ya, tampilkan' : 'Ya, sembunyikan',
                details: this.selectionDetails(),
            });

            if (data) {
                const done = new Set(data.processed.map((item) => item.id));
                this.items = this.items.map((animal) => (done.has(animal.id) ? { ...animal, is_published: isPublished } : animal));
                this.selectedIds = data.skipped.map((item) => item.id).filter((id) => this.isSelected(id));
            }
        },

        async bulkTrash() {
            const count = this.selectedIds.length;
            const data = await runBulkAction(Alpine, {
                url: 'animals/bulk/trash',
                ids: [...this.selectedIds],
                title: `Pindahkan ${count} ternak ke Sampah?`,
                message: 'Ternak hilang dari daftar dan website, QR-nya dilepas. Ternak yang sudah dipesan atau terjual akan dilewati. Anda masih bisa memulihkannya dari Sampah.',
                confirmText: 'Ya, pindahkan',
                tone: 'danger',
                details: this.selectionDetails(),
            });

            if (data) {
                this.load();
            }
        },

        async bulkPrintQr(printUrl) {
            const count = this.selectedIds.length;
            const ids = [...this.selectedIds];
            const confirmed = await Alpine.store('confirm').ask({
                title: `Cetak QR untuk ${count} ternak?`,
                message: 'Halaman cetak dibuka dengan label QR yang terpasang di ternak ini. Ternak yang belum punya QR tidak ikut dicetak.',
                confirmText: 'Buka halaman cetak',
                details: [{ label: 'Jumlah dipilih', value: String(count) }, ...this.selectionDetails()],
            });

            if (confirmed) {
                const url = new URL(printUrl, window.location.origin);
                ids.forEach((id) => url.searchParams.append('ternak[]', id));
                window.location.assign(url.pathname + url.search);
            }
        },

        /** Short red-dot hint on a card: only for animals that still need work. */
        attention(animal) {
            if (!['available', 'booked'].includes(animal.status.value)) {
                return null;
            }

            if (!animal.last_weighed_at) {
                return 'Belum pernah ditimbang';
            }

            const days = Math.floor((Date.now() - new Date(`${animal.last_weighed_at}T00:00:00`).getTime()) / 86400000);

            return days > STALE_DAYS ? `Belum ditimbang ${days} hari` : null;
        },

        /** The name line under the big tag number: skip it when the "name" only repeats the tag. */
        subtitle(animal) {
            const named = animal.name && animal.name !== animal.tag_number ? animal.name : null;

            return [named, animal.breed?.name].filter(Boolean).join(' · ') || animal.species.label;
        },

        weightLabel(animal) {
            return animal.current_weight_kg ? this.$fmt.kg(animal.current_weight_kg) : 'Belum ditimbang';
        },
    }));
}
