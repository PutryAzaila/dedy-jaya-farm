import { api, latest } from '../../../lib/api';
import { notify } from '../../../lib/notify';
import { failureMessage, flattenFieldErrors } from '../../../lib/form-helpers';

const SPECIES_KEYS = ['cow', 'goat'];
const MAX_ALIASES = 10;

const blankForm = (species = 'cow', sortOrder = 1) => ({ species, name: '', aliases: '', sort_order: sortOrder });

/** "po, ongole,, PO" -> ["po", "ongole"] (the API normalises again; this keeps the form honest). */
const parseAliases = (text) => [...new Set(String(text).split(/[,\n]/).map((alias) => alias.trim().toLowerCase()).filter(Boolean))];

/**
 * /dashboard/ras (data-page="dashboard/breeds/index"): breeds per species with search, create,
 * edit (name, search aliases, order) and delete (only when no animal uses the breed).
 * Data: GET/POST /api/v1/breeds, PUT/DELETE /api/v1/breeds/{id}.
 */
export default function init(Alpine) {
    Alpine.data('breedsPage', ({ canCreate = false } = {}) => ({
        species: 'cow',
        q: '',
        items: [],
        loading: true,
        error: null,
        fetcher: latest(),
        editing: null,
        form: blankForm(),
        errors: {},
        saving: false,
        canCreate,

        init() {
            const params = new URLSearchParams(window.location.search);
            this.species = SPECIES_KEYS.includes(params.get('species')) ? params.get('species') : 'cow';
            this.q = (params.get('q') ?? '').slice(0, 100);
            this.load();
        },

        get speciesLabel() {
            return this.species === 'goat' ? 'kambing' : 'sapi';
        },

        get noMatches() {
            return !this.loading && !this.error && this.items.length === 0;
        },

        syncUrl() {
            const url = new URL(window.location.href);
            ['species', 'q'].forEach((key) => url.searchParams.delete(key));

            if (this.species !== 'cow') url.searchParams.set('species', this.species);
            if (this.q.trim()) url.searchParams.set('q', this.q.trim());

            window.history.replaceState(window.history.state, '', url);
        },

        async load() {
            this.syncUrl();
            this.loading = true;
            this.error = null;

            try {
                const response = await this.fetcher('breeds', { species: this.species, q: this.q.trim() || undefined }, { silent: true });
                this.items = response?.data ?? [];
            } catch (error) {
                if (error.isAbort) {
                    return;
                }

                this.items = [];
                this.error = error.isNetwork || error.isTimeout
                    ? 'Koneksi bermasalah. Periksa sinyal lalu coba lagi.'
                    : 'Daftar ras gagal dimuat.';
            }

            this.loading = false;
        },

        setSpecies(value) {
            this.species = value;
            this.load();
        },

        nextSortOrder() {
            return this.q.trim() ? 1 : (Math.max(0, ...this.items.map((item) => item.sort_order)) + 1);
        },

        openCreate() {
            this.editing = null;
            this.form = blankForm(this.species, this.nextSortOrder());
            this.errors = {};
            this.$dispatch('open-modal', 'form-ras');
        },

        openEdit(breed) {
            this.editing = breed;
            this.form = { species: breed.species, name: breed.name, aliases: breed.aliases.join(', '), sort_order: breed.sort_order };
            this.errors = {};
            this.$dispatch('open-modal', 'form-ras');
        },

        validate() {
            const errors = {};
            const name = this.form.name.trim();

            if (name.length < 2) {
                errors.name = 'Nama ras paling sedikit 2 huruf.';
            }

            if (parseAliases(this.form.aliases).length > MAX_ALIASES) {
                errors.aliases = `Nama lain paling banyak ${MAX_ALIASES}.`;
            }

            const order = Number(this.form.sort_order);

            if (this.form.sort_order === '' || !Number.isInteger(order) || order < 0) {
                errors.sort_order = 'Urutan harus angka bulat, 0 atau lebih.';
            }

            return errors;
        },

        async save() {
            if (this.saving) {
                return;
            }

            this.errors = this.validate();

            if (Object.keys(this.errors).length) {
                return;
            }

            this.saving = true;
            const body = { name: this.form.name.trim(), aliases: parseAliases(this.form.aliases), sort_order: Number(this.form.sort_order) };

            try {
                const response = this.editing
                    ? await api.put(`breeds/${this.editing.id}`, body, { silent: true })
                    : await api.post('breeds', { ...body, species: this.form.species, strict: true }, { silent: true });

                this.$dispatch('close-modal', 'form-ras');
                notify.success(response.message);

                if (!this.editing && this.form.species !== this.species) {
                    this.species = this.form.species;
                }

                await this.load();
            } catch (error) {
                if (error.isValidation) {
                    this.errors = flattenFieldErrors(error.fieldErrors);
                } else {
                    notify.error(failureMessage(error));
                }
            } finally {
                this.saving = false;
            }
        },

        async remove(breed) {
            if (!breed.can_delete) {
                notify.warn(`Ras ${breed.name} masih dipakai ${breed.animals_count} ternak. Ganti ras ternaknya dulu.`);

                return;
            }

            const deleted = await Alpine.store('confirm').ask({
                title: `Hapus ras ${breed.name}?`,
                message: 'Ras ini belum dipakai ternak mana pun. Setelah dihapus, ras hilang dari pilihan di formulir ternak dan dari pencarian.',
                confirmText: 'Ya, hapus ras',
                tone: 'danger',
                details: [
                    { label: 'Ras', value: breed.name },
                    { label: 'Jenis', value: this.speciesLabel },
                ],
                action: async () => {
                    const response = await api.delete(`breeds/${breed.id}`, { silent: true });
                    notify.success(response.message);
                },
            });

            if (deleted) {
                await this.load();
            }
        },
    }));
}
