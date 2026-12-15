import { api, latest } from '../../../lib/api';
import { showFlash, toneClass } from './shared';

const STATUS_KEYS = ['active', 'available', 'booked', 'sold', 'archived', 'all'];
const SPECIES_KEYS = ['', 'cow', 'goat'];

/**
 * Dashboard "Ternak" list (data-page="dashboard/animals/index").
 * Filters (q, species, status) live in the URL so Back / refresh keep them.
 */
export default function init(Alpine) {
    Alpine.data('animalsIndex', () => ({
        q: '',
        species: '',
        status: 'active',
        items: [],
        counts: null,
        total: null,
        nextUrl: null,
        initialLoading: true,
        loadingMore: false,
        error: null,
        fetcher: latest(),
        searchTimer: null,
        requestId: 0,

        init() {
            const params = new URLSearchParams(window.location.search);
            this.q = (params.get('q') ?? '').slice(0, 100);
            this.species = SPECIES_KEYS.includes(params.get('species') ?? '') ? (params.get('species') ?? '') : '';
            this.status = STATUS_KEYS.includes(params.get('status')) ? params.get('status') : 'active';

            this.load();
            showFlash(Alpine, api, () => this.load());
        },

        get hasMore() {
            return this.nextUrl !== null;
        },
        get isFiltered() {
            return this.q.trim() !== '' || this.species !== '' || this.status !== 'active';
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
            };
        },

        syncUrl() {
            const url = new URL(window.location.href);
            const query = this.query();
            ['q', 'species', 'status'].forEach((key) => url.searchParams.delete(key));

            if (query.q) url.searchParams.set('q', query.q);
            if (query.species) url.searchParams.set('species', query.species);
            if (query.status !== 'active') url.searchParams.set('status', query.status);

            window.history.replaceState(window.history.state, '', url);
        },

        onSearchInput() {
            clearTimeout(this.searchTimer);
            this.searchTimer = setTimeout(() => this.load(), 350);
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

        resetFilters() {
            this.q = '';
            this.species = '';
            this.status = 'active';
            this.load();
        },

        async load() {
            clearTimeout(this.searchTimer);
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

        weightLabel(animal) {
            return animal.current_weight_kg ? this.$fmt.kg(animal.current_weight_kg) : 'Belum ditimbang';
        },
    }));
}
