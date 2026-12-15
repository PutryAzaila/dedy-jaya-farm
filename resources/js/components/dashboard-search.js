import { api } from '../lib/api';
import { createSearch } from '../lib/debounce';
import { closeLayer, openLayer, topLayer } from '../lib/layers';
import { toneClass } from '../pages/dashboard/animals/shared';

const MIN_LENGTH = 2;
const PREVIEW_LIMIT = 6;
/** Pause after the last keystroke before searching (also set on the input as x-on:input.debounce). */
export const DASHBOARD_SEARCH_DEBOUNCE = 450;

/**
 * Dashboard top-bar search with a live preview of matching animals (all statuses, incl. sold/archived),
 * so the operator sees whether the animal exists before pressing Enter.
 * Progressive enhancement of the GET form to /dashboard/ternak?q=… (still works without JS).
 *
 * x-data="dashboardSearch({ q: '…', listUrl: '/dashboard/ternak' })"
 * Keyboard: ↓/↑ move through the results, Enter opens the highlighted animal (or the full list), Esc closes.
 *
 * Debounced on the input itself (x-on:input.debounce.450ms="onInput()"), so nothing runs while the operator is
 * still typing; createSearch then sends at once, aborts an older request and skips a repeated term.
 * The previous results stay on screen until the new ones arrive (no flashing skeleton between keystrokes).
 */
export function dashboardSearch({ q = '', listUrl = '/dashboard/ternak' } = {}) {
    let search = null;
    const layerId = `dashboard-search-${Math.random().toString(36).slice(2, 8)}`;

    return {
        query: q,
        open: false,
        loading: false,
        failed: false,
        results: [],
        total: 0,
        searched: '',
        active: -1,

        init() {
            search = createSearch({
                request: (term, signal) => api.get('animals', { q: term, status: 'all', per_page: PREVIEW_LIMIT }, { signal, silent: true }),
                minLength: MIN_LENGTH,
                delay: 0,
                onPendingChange: (busy) => (this.loading = busy),
            });
        },

        destroy() {
            search?.cancel?.();
            closeLayer(layerId);
        },

        get trimmed() {
            return this.query.replace(/\s+/g, ' ').trim();
        },

        get tooShort() {
            return this.trimmed.length < MIN_LENGTH;
        },

        get listHref() {
            return this.trimmed ? `${listUrl}?q=${encodeURIComponent(this.trimmed)}` : listUrl;
        },

        get moreLabel() {
            return this.total > this.results.length ? `Lihat semua ${this.total} hasil` : 'Buka di daftar ternak';
        },

        toneClass,

        show() {
            if (!this.open) {
                this.open = true;
                openLayer(layerId, () => this.close());
            }
        },

        close() {
            this.open = false;
            this.active = -1;
            closeLayer(layerId);
        },

        async onInput() {
            this.active = -1;
            this.failed = false;

            if (this.tooShort) {
                search.cancel();
                this.results = [];
                this.total = 0;
                this.searched = '';
                this.close();

                return;
            }

            this.show();

            try {
                const result = await search.run(this.trimmed);

                if (!result || result.short) {
                    return;
                }

                this.results = result.data?.data ?? [];
                this.total = result.data?.meta?.total ?? this.results.length;
                this.searched = result.term;
            } catch (error) {
                if (!error?.isAbort) {
                    this.failed = true;
                    this.results = [];
                }
            }
        },

        move(step) {
            if (!this.open) {
                this.show();
            }

            // Options: every result plus the "see all" link; -1 = back in the input.
            const options = this.results.length + (this.trimmed ? 1 : 0);

            if (options === 0) {
                return;
            }

            let next = this.active + step;

            if (next >= options) {
                next = -1;
            } else if (next < -1) {
                next = options - 1;
            }

            this.active = next;

            this.$nextTick(() => this.$refs.panel?.querySelector(`[data-index="${this.active}"]`)?.scrollIntoView({ block: 'nearest' }));
        },

        submit(event) {
            // Only trust the highlighted row when it belongs to what is typed now (Enter during the debounce pause).
            const animal = this.searched.toLowerCase() === this.trimmed.toLowerCase() ? this.results[this.active] : null;

            if (animal) {
                event.preventDefault();
                window.location.href = animal.admin_url;

                return;
            }

            if (!this.trimmed) {
                event.preventDefault();
                this.$refs.input?.focus();
            }
        },

        onEscape() {
            if (this.open && topLayer() === layerId) {
                this.close();
            } else if (this.query) {
                this.query = '';
                this.results = [];
            }
        },

        subtitle(animal) {
            return [animal.species?.label, animal.breed?.name, animal.display_name && !animal.display_name.includes(animal.tag_number) ? animal.display_name : null]
                .filter(Boolean)
                .join(' · ');
        },
    };
}
