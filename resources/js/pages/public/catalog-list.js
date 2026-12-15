import { latest } from '../../lib/api';
import * as fmt from '../../lib/format';

const PER_PAGE = 12;
const GENDERS = { jantan: 'Jantan', betina: 'Betina' };
const SPECIES = { cow: 'Sapi', goat: 'Kambing' };

const emptyForm = () => ({
    species: '',
    breed: '',
    gender: '',
    weight_min: '',
    weight_max: '',
    price_min: '',
    price_max: '',
    qurban: false,
    sort: '',
});

/** Drop empty values so the API and the URL only carry real filters. */
function clean(form) {
    const result = {};

    for (const [key, value] of Object.entries(form)) {
        if (value === '' || value === null || value === undefined || value === false) {
            continue;
        }

        result[key] = value === true ? 1 : value;
    }

    return result;
}

/**
 * Public catalog / sold gallery list. The first page is server-rendered (SSR cards carry
 * x-show="showServerCards"); filters reload the list from GET /api/v1/public/animals and
 * "Muat lagi" appends the next page.
 *
 * Config: { species, basePath, filters, page, lastPage, total, breeds, pricePresets, ssrCount, noun }
 */
export function registerCatalogList(Alpine) {
    Alpine.data('publicCatalog', (config) => ({
        fixedSpecies: config.species ?? null,
        fixedStatus: config.filters?.status ?? null,
        breeds: config.breeds ?? [],
        pricePresets: config.pricePresets ?? [],
        noun: config.noun ?? 'ternak',
        form: { ...emptyForm(), ...config.filters, qurban: Boolean(config.filters?.qurban) },
        applied: {},
        items: [],
        page: config.page ?? 1,
        lastPage: config.lastPage ?? 1,
        total: config.total ?? 0,
        ssrCount: config.ssrCount ?? 0,
        showServerCards: true,
        loading: false,
        appending: false,
        error: null,
        failedAppend: false,
        lastRequest: { page: 1, append: false },
        fetcher: latest(),

        previewTotal: null,
        previewTimer: null,
        previewFetcher: latest(),

        init() {
            this.applied = clean(this.form);

            // Live count on the filter sheet's apply button ("Tampilkan 12 ternak").
            this.$watch('form', () => this.schedulePreview());
        },

        get breedChoices() {
            return this.breedOptions.map((breed) => ({
                value: breed.slug,
                label: breed.name,
                description: breed.count ? `${breed.count} tersedia` : undefined,
            }));
        },

        get previewText() {
            if (this.previewTotal === null) {
                return 'Tampilkan hasil';
            }

            return this.previewTotal === 0 ? 'Belum ada yang cocok' : `Tampilkan ${fmt.number(this.previewTotal)} ${this.noun}`;
        },

        schedulePreview() {
            clearTimeout(this.previewTimer);
            this.previewTimer = setTimeout(() => this.loadPreview(), 350);
        },

        async loadPreview() {
            try {
                const response = await this.previewFetcher('public/animals', { ...clean(this.form), species: this.fixedSpecies || this.form.species || undefined, status: this.fixedStatus, page: 1, per_page: 1 }, { silent: true });
                this.previewTotal = response?.meta?.total ?? null;
            } catch (error) {
                if (!error?.isAbort) {
                    this.previewTotal = null;
                }
            }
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

        get summary() {
            if (this.loading && !this.appending) {
                return 'Mencari…';
            }

            return this.total === 0 ? `Tidak ada ${this.noun} yang cocok` : `${fmt.number(this.total)} ${this.noun} siap dilihat`;
        },

        get breedOptions() {
            const species = this.fixedSpecies || this.form.species;

            return species ? this.breeds.filter((breed) => breed.species === species) : this.breeds;
        },

        get activeCount() {
            return this.chips.length;
        },

        get chips() {
            const a = this.applied;
            const chips = [];

            if (a.species && !this.fixedSpecies) {
                chips.push({ key: 'species', label: SPECIES[a.species] ?? a.species });
            }

            if (a.breed) {
                chips.push({ key: 'breed', label: this.breeds.find((breed) => breed.slug === a.breed)?.name ?? a.breed });
            }

            if (a.gender) {
                chips.push({ key: 'gender', label: GENDERS[a.gender] ?? a.gender });
            }

            if (a.price_min || a.price_max) {
                const label = a.price_min && a.price_max
                    ? `${fmt.rupiahShort(a.price_min)} – ${fmt.rupiahShort(a.price_max)}`
                    : a.price_min ? `Di atas ${fmt.rupiahShort(a.price_min)}` : `Di bawah ${fmt.rupiahShort(a.price_max)}`;
                chips.push({ key: 'price', label });
            }

            if (a.weight_min || a.weight_max) {
                const label = a.weight_min && a.weight_max
                    ? `Berat ${a.weight_min}–${a.weight_max} kg`
                    : a.weight_min ? `Berat ≥ ${a.weight_min} kg` : `Berat ≤ ${a.weight_max} kg`;
                chips.push({ key: 'weight', label });
            }

            if (a.qurban) {
                chips.push({ key: 'qurban', label: 'Siap qurban' });
            }

            return chips;
        },

        isPrice(preset) {
            return String(this.form.price_min ?? '') === String(preset.min ?? '') && String(this.form.price_max ?? '') === String(preset.max ?? '');
        },

        togglePrice(preset) {
            if (this.isPrice(preset)) {
                this.form.price_min = '';
                this.form.price_max = '';
            } else {
                this.form.price_min = preset.min ?? '';
                this.form.price_max = preset.max ?? '';
            }
        },

        toggleQurban() {
            this.form.qurban = !this.form.qurban;
            this.apply();
        },

        removeChip(key) {
            if (key === 'price' || key === 'weight') {
                this.form[`${key}_min`] = '';
                this.form[`${key}_max`] = '';
            } else {
                this.form[key] = key === 'qurban' ? false : '';
            }

            this.apply();
        },

        reset() {
            this.form = emptyForm();
            this.apply();
        },

        query(page) {
            return {
                ...this.applied,
                species: this.fixedSpecies || this.applied.species,
                status: this.fixedStatus,
                page,
                per_page: PER_PAGE,
            };
        },

        syncUrl() {
            const url = new URL(config.basePath, window.location.origin);
            const { status, ...visible } = this.applied;

            for (const [key, value] of Object.entries(visible)) {
                if (!(key === 'species' && this.fixedSpecies)) {
                    url.searchParams.set(key, value);
                }
            }

            window.history.replaceState({}, '', url);
        },

        async apply() {
            const weightMin = Number(this.form.weight_min);
            const weightMax = Number(this.form.weight_max);

            if (this.form.weight_min !== '' && this.form.weight_max !== '' && weightMax < weightMin) {
                [this.form.weight_min, this.form.weight_max] = [this.form.weight_max, this.form.weight_min];
            }

            this.applied = clean(this.form);
            this.previewTotal = null;
            this.syncUrl();
            await this.load(1, false);
        },

        async more() {
            if (!this.hasMore || this.loading) {
                return;
            }

            await this.load(this.page + 1, true);
        },

        /** Repeat exactly the request that failed (a new filter list, or the next page). */
        retry() {
            return this.load(this.lastRequest.page, this.lastRequest.append);
        },

        async load(page, append) {
            this.loading = true;
            this.appending = append;
            this.error = null;
            this.failedAppend = false;
            this.lastRequest = { page, append };

            try {
                const response = await this.fetcher('public/animals', this.query(page), { silent: true });
                const rows = response?.data ?? [];

                if (append) {
                    this.items = [...this.items, ...rows];
                } else {
                    this.items = rows;
                    this.showServerCards = false;
                }

                this.page = response?.meta?.current_page ?? page;
                this.lastPage = response?.meta?.last_page ?? page;
                this.total = response?.meta?.total ?? this.items.length;
            } catch (error) {
                if (error.isAbort) {
                    return;
                }

                this.failedAppend = append;

                this.error = error.isNetwork || error.isTimeout
                    ? 'Koneksi bermasalah. Periksa sinyal HP Anda lalu coba lagi.'
                    : error.isValidation
                      ? 'Filter tidak bisa dipakai. Coba ubah atau hapus filternya.'
                      : 'Maaf, daftar ternak gagal dimuat.';
            } finally {
                this.loading = false;
                this.appending = false;
            }
        },
    }));
}
