import { latest } from '../../lib/api';
import * as fmt from '../../lib/format';
import { mountAllSearchBoxes, registerSearchBox, rememberSearch } from '../../alpine/search-box';

/**
 * /cari — the first page of results is server-rendered; this module adds the typeahead,
 * remembers the search for "Pencarian terakhir" and appends further pages ("Muat lagi").
 *
 * Config: { query, nextUrl (API URL of page 2 or null), total, ssrCount }
 */
export default function init(Alpine) {
    registerSearchBox(Alpine);
    mountAllSearchBoxes();

    Alpine.data('searchResults', (config) => ({
        items: [],
        nextUrl: config.nextUrl ?? null,
        total: config.total ?? 0,
        ssrCount: config.ssrCount ?? 0,
        loading: false,
        error: false,
        fetcher: latest(),

        init() {
            rememberSearch(config.query);
        },

        get hasMore() {
            return this.nextUrl !== null;
        },

        get shownText() {
            return `Menampilkan ${fmt.number(this.ssrCount + this.items.length)} dari ${fmt.number(this.total)} ternak`;
        },

        async more() {
            if (!this.hasMore || this.loading) {
                return;
            }

            this.loading = true;
            this.error = false;

            try {
                const response = await this.fetcher(this.nextUrl, null, { silent: true });
                const known = new Set(this.items.map((item) => item.id));
                this.items.push(...(response?.data ?? []).filter((item) => !known.has(item.id)));
                this.nextUrl = response?.links?.next ?? null;
                this.total = response?.meta?.total ?? this.total;
            } catch (error) {
                if (!error?.isAbort) {
                    this.error = true;
                }
            } finally {
                this.loading = false;
            }
        },
    }));
}
