import { api, latest } from '../../lib/api';
import * as fmt from '../../lib/format';
import { createSearch, debounce } from '../../lib/debounce';

const GENDERS = { jantan: 'Jantan', betina: 'Betina' };
const STATUSES = { available: 'Tersedia', booked: 'Sudah dipesan' };
const FILTER_KEYS = ['breed', 'gender', 'weight_min', 'weight_max', 'price_min', 'price_max', 'age_min', 'age_max', 'status', 'qurban', 'sort'];

const emptyForm = () => ({
    breed: '',
    gender: '',
    weight_min: '',
    weight_max: '',
    price_min: '',
    price_max: '',
    age_min: '',
    age_max: '',
    status: '',
    qurban: false,
    sort: '',
});

/** Drop empty values so the API and the URL only carry real filters. */
function clean(form) {
    const result = {};

    for (const key of FILTER_KEYS) {
        const value = form[key];

        if (value === '' || value === null || value === undefined || value === false) {
            continue;
        }

        result[key] = value === true ? 1 : value;
    }

    return result;
}

function swapIfReversed(form, key) {
    const min = form[`${key}_min`];
    const max = form[`${key}_max`];

    if (min !== '' && max !== '' && min !== null && max !== null && Number(max) < Number(min)) {
        form[`${key}_min`] = max;
        form[`${key}_max`] = min;
    }
}

function rangeLabel(min, max, format, { prefix = '', below = 'Di bawah', above = 'Mulai' } = {}) {
    if (min && max) {
        return `${prefix}${format(min)} – ${format(max)}`;
    }

    return min ? `${prefix}${above} ${format(min)}` : `${prefix}${below} ${format(max)}`;
}

function months(value) {
    const number = Number(value);

    return number >= 12 && number % 12 === 0 ? `${number / 12} tahun` : `${number} bulan`;
}

function errorMessage(error) {
    if (error?.isNetwork || error?.isTimeout) {
        return 'Koneksi bermasalah. Periksa sinyal HP Anda lalu coba lagi.';
    }

    return error?.isValidation ? 'Filter tidak bisa dipakai. Coba ubah atau hapus filternya.' : 'Maaf, daftar ternak gagal dimuat.';
}

/**
 * /sapi and /kambing — species catalog with the smart search toolbar.
 *
 * The first page (cards, chips, hints) is server-rendered; typing (debounced by <x-form.search>),
 * "Saring", "Siap qurban" and "Urutkan" reload the list from GET /api/v1/search scoped to the
 * species, keep the URL in sync and "Muat lagi" appends the next page.
 *
 * Config: { species, noun, basePath, q, filters, page, lastPage, total, ssrCount, breeds,
 *           pricePresets, agePresets, explanation }
 *
 * The "Saring" sheet runs inside <x-ui.modal>'s `overlay` scope (open, name, payload, show, close, …).
 * Never give this component a member with one of those names: the overlay's would shadow it.
 */
function speciesCatalog(config) {
    let component = null;
    const list = createSearch({
        minLength: 0,
        request: (key, signal) => api.get('search', Object.fromEntries(new URLSearchParams(key)), { signal, silent: true }),
        onPendingChange: (busy) => component && (component.loading = busy && !component.appending),
    });

    return {
        species: config.species,
        noun: config.noun ?? 'ternak',
        breeds: config.breeds ?? [],
        pricePresets: config.pricePresets ?? [],
        agePresets: config.agePresets ?? [],
        q: config.q ?? '',
        appliedQ: config.q ?? '',
        form: { ...emptyForm(), ...config.filters, qurban: Boolean(config.filters?.qurban) },
        applied: {},
        explanation: config.explanation ?? {},
        items: [],
        page: config.page ?? 1,
        lastPage: config.lastPage ?? 1,
        total: config.total ?? 0,
        ssrCount: config.ssrCount ?? 0,
        showServerCards: true,
        dirty: false,
        loading: false,
        appending: false,
        error: null,
        failedAppend: false,
        moreFetcher: latest(),
        previewTotal: null,
        previewFetcher: latest(),

        init() {
            component = this;
            this.applied = clean(this.form);

            // Live count on the filter sheet's apply button ("Tampilkan 12 sapi").
            const schedulePreview = debounce(() => this.loadPreview());
            this.$watch('form', () => schedulePreview());
        },

        destroy() {
            list.cancel();
        },

        params(page, filters = this.applied, q = this.appliedQ) {
            const params = { species: this.species, ...filters };

            if (q.trim() !== '') {
                params.q = q.trim();
            }

            if (page > 1) {
                params.page = page;
            }

            return params;
        },

        get breedChoices() {
            return this.breeds.map((breed) => ({
                value: breed.slug,
                label: breed.name,
                description: breed.count ? `${breed.count} tersedia` : undefined,
            }));
        },

        get hasMore() {
            return this.page < this.lastPage;
        },

        get shownCount() {
            return (this.showServerCards ? this.ssrCount : 0) + this.items.length;
        },

        get shownText() {
            return this.total ? `Menampilkan ${fmt.number(this.shownCount)} dari ${fmt.number(this.total)} ${this.noun}` : '';
        },

        get isNarrowed() {
            return this.appliedQ.trim() !== '' || Object.keys(this.applied).length > 0;
        },

        get summary() {
            if (this.loading) {
                return 'Mencari…';
            }

            if (this.total === 0) {
                return `Tidak ada ${this.noun} yang cocok`;
            }

            return this.isNarrowed ? `${fmt.number(this.total)} ${this.noun} ditemukan` : `${fmt.number(this.total)} ${this.noun} siap dilihat`;
        },

        get heading() {
            if (this.explanation.relaxed) {
                return this.explanation.relaxed_message;
            }

            return this.isNarrowed ? 'Hasil yang cocok' : `${this.noun.charAt(0).toUpperCase()}${this.noun.slice(1)} terbaru`;
        },

        get emptyTitle() {
            return this.isNarrowed ? `Belum ada ${this.noun} yang cocok` : `Belum ada ${this.noun} yang tersedia`;
        },

        get showSuggestion() {
            const suggestion = this.explanation.suggestion;

            return Boolean(suggestion && !suggestion.applied && suggestion.query.toLowerCase().trim() !== this.appliedQ.toLowerCase().trim());
        },

        get queryChips() {
            return this.explanation.interpretation ?? [];
        },

        get filterCount() {
            return this.filterChips.length;
        },

        get filterChips() {
            const a = this.applied;
            const chips = [];

            if (a.breed) {
                chips.push({ key: 'breed', label: this.breeds.find((breed) => breed.slug === a.breed)?.name ?? a.breed });
            }

            if (a.gender) {
                chips.push({ key: 'gender', label: GENDERS[a.gender] ?? a.gender });
            }

            if (a.status) {
                chips.push({ key: 'status', label: STATUSES[a.status] ?? a.status });
            }

            if (a.price_min || a.price_max) {
                chips.push({ key: 'price', label: rangeLabel(a.price_min, a.price_max, fmt.rupiahShort) });
            }

            if (a.weight_min || a.weight_max) {
                chips.push({ key: 'weight', label: rangeLabel(a.weight_min, a.weight_max, (kg) => `${kg} kg`, { prefix: 'Berat ', below: 'maks.', above: 'mulai' }) });
            }

            if (a.age_min || a.age_max) {
                chips.push({ key: 'age', label: rangeLabel(a.age_min, a.age_max, months, { prefix: 'Umur ', below: 'sampai', above: 'mulai' }) });
            }

            return chips;
        },

        get previewText() {
            if (this.previewTotal === null) {
                return 'Tampilkan hasil';
            }

            return this.previewTotal === 0 ? 'Belum ada yang cocok' : `Tampilkan ${fmt.number(this.previewTotal)} ${this.noun}`;
        },

        async loadPreview() {
            const filters = clean(this.form);

            if (JSON.stringify(filters) === JSON.stringify(this.applied)) {
                this.previewTotal = null;

                return;
            }

            try {
                const response = await this.previewFetcher('search', this.params(1, filters), { silent: true });
                this.previewTotal = response?.meta?.total ?? null;
            } catch (error) {
                if (!error?.isAbort) {
                    this.previewTotal = null;
                }
            }
        },

        isPreset(prefix, preset) {
            return String(this.form[`${prefix}_min`] ?? '') === String(preset.min ?? '') && String(this.form[`${prefix}_max`] ?? '') === String(preset.max ?? '');
        },

        togglePreset(prefix, preset) {
            const active = this.isPreset(prefix, preset);
            this.form[`${prefix}_min`] = active ? '' : (preset.min ?? '');
            this.form[`${prefix}_max`] = active ? '' : (preset.max ?? '');
        },

        toggleQurban() {
            this.form.qurban = !this.form.qurban;
            this.apply();
        },

        onSearch(detail) {
            this.q = detail.q ?? '';
            this.apply();
        },

        useQuery(query) {
            this.q = query ?? '';
            this.apply();
        },

        removeFilter(key) {
            if (['price', 'weight', 'age'].includes(key)) {
                this.form[`${key}_min`] = '';
                this.form[`${key}_max`] = '';
            } else {
                this.form[key] = key === 'qurban' ? false : '';
            }

            this.apply();
        },

        reset() {
            this.form = emptyForm();
            this.q = '';
            this.apply();
        },

        resetFilters() {
            const sort = this.form.sort;
            this.form = { ...emptyForm(), sort };
            this.apply();
        },

        syncUrl() {
            const url = new URL(config.basePath, window.location.origin);

            for (const [key, value] of Object.entries(this.params(1))) {
                if (key !== 'species') {
                    url.searchParams.set(key, value);
                }
            }

            window.history.replaceState(window.history.state, '', url);
        },

        /** Reload the list for the current words + filters (aborts an older request, skips repeats). */
        async apply() {
            swapIfReversed(this.form, 'weight');
            swapIfReversed(this.form, 'price');
            swapIfReversed(this.form, 'age');
            this.applied = clean(this.form);
            this.appliedQ = this.q.trim();
            this.previewTotal = null;
            this.syncUrl();
            this.moreFetcher = latest();
            this.appending = false;
            this.error = null;
            this.failedAppend = false;

            try {
                const result = await list.run(new URLSearchParams(this.params(1)).toString(), { immediate: true });

                if (result && !result.short) {
                    this.renderResults(result.data, false);
                }
            } catch (error) {
                this.error = errorMessage(error);
            }
        },

        async more() {
            if (!this.hasMore || this.loading || this.appending) {
                return;
            }

            this.appending = true;
            this.error = null;
            this.failedAppend = false;

            try {
                this.renderResults(await this.moreFetcher('search', this.params(this.page + 1), { silent: true }), true);
            } catch (error) {
                if (!error?.isAbort) {
                    this.failedAppend = true;
                    this.error = errorMessage(error);
                }
            } finally {
                this.appending = false;
            }
        },

        retry() {
            return this.failedAppend ? this.more() : list.run(new URLSearchParams(this.params(1)).toString(), { immediate: true, force: true })
                .then((result) => result && !result.short && this.renderResults(result.data, false))
                .catch((error) => (this.error = errorMessage(error)));
        },

        renderResults(response, append) {
            const rows = response?.data ?? [];

            if (append) {
                const known = new Set(this.items.map((item) => item.id));
                this.items = [...this.items, ...rows.filter((item) => !known.has(item.id))];
            } else {
                this.items = rows;
                this.showServerCards = false;
                this.dirty = true;
                this.explanation = {
                    interpretation: response?.interpretation ?? [],
                    suggestion: response?.suggestion ?? null,
                    relaxed: Boolean(response?.relaxed),
                    relaxed_message: response?.relaxed_message ?? null,
                    hint: response?.hint ?? null,
                    other_species: response?.other_species ?? null,
                };
            }

            this.page = response?.meta?.current_page ?? this.page;
            this.lastPage = response?.meta?.last_page ?? this.page;
            this.total = response?.meta?.total ?? this.items.length;
        },
    };
}

export default function init(Alpine) {
    Alpine.data('speciesCatalog', speciesCatalog);
}
