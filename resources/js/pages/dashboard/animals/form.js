import { api } from '../../../lib/api';
import { rupiahRange, formatDateLong, kg } from '../../../lib/format';
import { notify } from '../../../lib/notify';
import { readJson, setFlash } from './shared';

/**
 * New animal (stepper) and edit animal (single page) — data-page="dashboard/animals/form".
 * Create: POST /animals, then optional photo upload (POST /animals/{id}/photos) and cover choice.
 * Edit:   GET /animals/{id} → PUT /animals/{id}.
 */
const STEPS = [
    { key: 'identity', title: 'Data utama', fields: ['species', 'tag_number', 'name', 'breed_id', 'breed_name', 'gender', 'arrived_at'] },
    { key: 'price', title: 'Berat, harga & foto', fields: ['price_min', 'price_max', 'initial_weight_kg', 'birth_date', 'birth_date_is_estimate', 'coat_color', 'details', 'description', 'is_published', 'qurban_override', 'photos'] },
    { key: 'review', title: 'Periksa', fields: [] },
];

/** Fields that live inside the collapsible "Data tambahan". */
const EXTRA_FIELDS = ['birth_date', 'birth_date_is_estimate', 'coat_color', 'details', 'description', 'qurban_override'];

const emptyDetails = (species) => (species === 'goat' ? { ear_type: '', is_lactating: false } : { body_condition_score: '', is_nose_roped: false });

const today = () => {
    const now = new Date();

    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
};

export default function init(Alpine) {
    Alpine.data('animalForm', () => ({
        config: readJson('animal-form-config', {}),
        mode: 'create',
        animalId: null,
        steps: STEPS,
        step: 0,
        ready: false,
        loadError: null,
        saving: false,
        savingLabel: 'Menyimpan…',
        errors: {},
        form: {
            species: '',
            tag_number: '',
            name: '',
            breed_id: null,
            gender: '',
            birth_date: '',
            birth_date_is_estimate: false,
            arrived_at: today(),
            coat_color: '',
            price_min: null,
            price_max: null,
            initial_weight_kg: '',
            description: '',
            is_published: true,
            qurban: 'auto',
            details: emptyDetails('cow'),
        },
        original: null,

        // Breed chosen in the combobox: an existing row (breed_id) or a new name created at submit time
        breedName: '',
        newBreedName: '',
        extraOpen: false,
        created: null,
        photoNote: '',

        async init() {
            this.animalId = this.config.animalId ?? null;
            this.mode = this.animalId ? 'edit' : 'create';
            this.extraOpen = Boolean(this.animalId);

            if (this.mode === 'edit') {
                await this.loadAnimal();
            } else {
                const preset = new URLSearchParams(window.location.search).get('jenis');
                if (preset === 'sapi' || preset === 'kambing') {
                    this.chooseSpecies(preset === 'sapi' ? 'cow' : 'goat');
                }
                this.ready = true;
            }

            window.addEventListener('beforeunload', (event) => {
                if (this.isDirty && !this.saving) {
                    event.preventDefault();
                }
            });
        },

        get isCreate() {
            return this.mode === 'create';
        },
        get visibleSteps() {
            return this.isCreate ? this.steps : this.steps.filter((step) => !['photos', 'review'].includes(step.key));
        },
        get currentStep() {
            return this.visibleSteps[this.step];
        },
        get isLastStep() {
            return this.step === this.visibleSteps.length - 1;
        },
        get speciesLabel() {
            return this.config.options?.species?.[this.form.species]?.label ?? 'Ternak';
        },
        get maxWeight() {
            return this.config.options?.species?.[this.form.species]?.max_weight ?? 2000;
        },
        get isDirty() {
            return this.original !== null && JSON.stringify(this.payload()) !== this.original;
        },
        get priceSummary() {
            const min = this.form.price_min ?? this.form.price_max;
            const max = this.form.price_max ?? this.form.price_min;

            return min === null || min === undefined ? 'Belum diisi (tampil "Hubungi kami")' : rupiahRange(min, max);
        },
        get qurbanSummary() {
            return { auto: 'Otomatis sesuai umur', yes: 'Ya, layak qurban', no: 'Tidak untuk qurban' }[this.form.qurban];
        },

        isVisible(key) {
            return !this.isCreate || this.currentStep?.key === key;
        },

        hasError(field) {
            return Boolean(this.errors[field]);
        },

        chooseSpecies(species) {
            if (this.form.species === species) {
                return;
            }

            this.form.species = species;
            this.form.breed_id = null;
            this.breedName = '';
            this.newBreedName = '';
            this.form.details = emptyDetails(species);
            delete this.errors.species;
        },

        /** Combobox change: a picked row, a cleared field, or a brand-new name ("Tambah ras baru"). */
        onBreedChange(detail) {
            // Native `change` events from the inner text input bubble up too; only the component's own events carry an object.
            if (!detail || typeof detail !== 'object') {
                return;
            }

            const { option, created } = detail;
            this.newBreedName = created ?? '';
            this.breedName = option?.label ?? created ?? '';
            delete this.errors.breed_id;
        },

        /** Create the typed breed (once) right before saving; returns false when it failed. */
        async ensureBreed() {
            if (this.form.breed_id || !this.newBreedName) {
                return true;
            }

            try {
                const response = await api.post('breeds', { species: this.form.species, name: this.newBreedName });
                this.form.breed_id = response.data.id;
                this.breedName = response.data.name;
                this.newBreedName = '';

                return true;
            } catch (error) {
                if (error.isValidation) {
                    this.errors.breed_id = error.fieldErrors?.name ?? error.message;
                }

                return false;
            }
        },

        async loadAnimal() {
            this.loadError = null;

            try {
                const { data } = await api.get(`animals/${this.animalId}`, null, { silent: true });
                this.form = {
                    species: data.species.value,
                    tag_number: data.tag_number,
                    name: data.name ?? '',
                    breed_id: data.breed?.id ?? null,
                    gender: data.gender.value,
                    birth_date: data.birth_date ?? '',
                    birth_date_is_estimate: Boolean(data.birth_date_is_estimate),
                    arrived_at: data.arrived_at,
                    coat_color: data.coat_color ?? '',
                    price_min: data.price_min,
                    price_max: data.price_max,
                    initial_weight_kg: '',
                    description: data.description ?? '',
                    is_published: Boolean(data.is_published),
                    qurban: data.qurban_override === null ? 'auto' : data.qurban_override ? 'yes' : 'no',
                    details: data.species.value === 'goat'
                        ? { ear_type: data.details?.ear_type?.value ?? '', is_lactating: Boolean(data.details?.is_lactating) }
                        : { body_condition_score: data.details?.body_condition_score ?? '', is_nose_roped: Boolean(data.details?.is_nose_roped) },
                };
                this.breedName = data.breed?.name ?? '';
                this.original = JSON.stringify(this.payload());
                this.ready = true;
            } catch (error) {
                this.loadError = error.status === 404 ? 'Ternak ini tidak ditemukan. Mungkin sudah dihapus.' : 'Data ternak gagal dimuat.';
            }
        },

        /** Client-side checks so the farmer gets feedback before tapping "Lanjut". */
        validateStep(key) {
            const errors = {};
            const form = this.form;

            if (key === 'identity' || key === 'all') {
                if (this.isCreate && !form.species) errors.species = 'Pilih jenis ternak (sapi atau kambing).';
                if (!String(form.tag_number).trim()) errors.tag_number = 'Nomor ternak wajib diisi.';
            }

            if (key === 'identity' || key === 'all') {
                if (!form.breed_id && !this.newBreedName) errors.breed_id = 'Pilih atau ketik ras ternak.';
                if (!form.gender) errors.gender = 'Pilih jenis kelamin.';
                if (!form.arrived_at) errors.arrived_at = 'Tanggal masuk kandang wajib diisi.';
                if (form.arrived_at && form.arrived_at > today()) errors.arrived_at = 'Tanggal masuk kandang tidak boleh setelah hari ini.';
                if (form.birth_date && form.arrived_at && form.arrived_at < form.birth_date) errors.arrived_at = 'Tanggal masuk kandang tidak boleh sebelum tanggal lahir.';
            }

            if (key === 'price' || key === 'all') {
                if (form.price_min !== null && form.price_max !== null && form.price_max < form.price_min) {
                    errors.price_max = 'Harga tertinggi tidak boleh lebih kecil dari harga terendah.';
                }
                const weight = Number(form.initial_weight_kg);
                if (form.birth_date && form.birth_date > today()) errors.birth_date = 'Tanggal lahir tidak boleh setelah hari ini.';
                if (this.isCreate && this.hasInitialWeight && (weight < 1 || weight > this.maxWeight)) {
                    errors.initial_weight_kg = `Berat ${this.speciesLabel.toLowerCase()} antara 1 sampai ${this.maxWeight} kg.`;
                }
            }

            this.errors = key === 'all' ? errors : { ...this.withoutStepErrors(key), ...errors };
            this.openExtraOnError();

            return Object.keys(errors).length === 0;
        },

        get hasInitialWeight() {
            const value = this.form.initial_weight_kg;

            return value !== '' && value !== null && value !== undefined;
        },

        /** Make sure a problem inside the collapsed "Data tambahan" is visible. */
        openExtraOnError() {
            if (Object.keys(this.errors).some((field) => EXTRA_FIELDS.some((name) => field === name || field.startsWith(`${name}.`)))) {
                this.extraOpen = true;
            }
        },

        withoutStepErrors(key) {
            const fields = this.steps.find((step) => step.key === key)?.fields ?? [];

            return Object.fromEntries(Object.entries(this.errors).filter(([field]) => !fields.some((name) => field === name || field.startsWith(`${name}.`))));
        },

        next() {
            if (!this.validateStep(this.currentStep.key)) {
                this.focusFirstError();

                return;
            }

            this.step = Math.min(this.step + 1, this.visibleSteps.length - 1);
            this.scrollTop();
        },

        back() {
            if (this.step === 0) {
                return;
            }

            this.step--;
            this.scrollTop();
        },

        goTo(index) {
            if (index < this.step) {
                this.step = index;
                this.scrollTop();
            }
        },

        /**
         * The form's root element. Not `$root`: that magic resolves from the element that ran the handler, and the
         * save button's <template x-if> is removed once the animal is created, leaving `$root` undefined.
         */
        formRoot() {
            return document.getElementById('animal-form');
        },

        scrollTop() {
            this.$nextTick(() => this.formRoot()?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' }));
        },

        focusFirstError() {
            this.$nextTick(() => this.formRoot()?.querySelector('[aria-invalid="true"], [data-error]:not([hidden])')?.scrollIntoView({ block: 'center' }));
        },

        payload() {
            const form = this.form;
            const toNull = (value) => (value === '' || value === undefined ? null : value);
            const details = Object.fromEntries(Object.entries(form.details).map(([key, value]) => [key, toNull(value)]));

            if (form.species === 'goat' && form.gender === 'jantan') {
                details.is_lactating = false;
            }

            const body = {
                tag_number: String(form.tag_number).trim(),
                name: toNull(String(form.name).trim()),
                breed_id: form.breed_id,
                gender: form.gender,
                birth_date: toNull(form.birth_date),
                birth_date_is_estimate: Boolean(form.birth_date && form.birth_date_is_estimate),
                arrived_at: form.arrived_at,
                coat_color: toNull(String(form.coat_color).trim()),
                price_min: form.price_min ?? null,
                price_max: form.price_max ?? null,
                description: toNull(String(form.description).trim()),
                is_published: Boolean(form.is_published),
                qurban_override: { auto: null, yes: true, no: false }[form.qurban],
                details,
            };

            if (this.isCreate) {
                body.species = form.species;
                body.initial_weight_kg = this.hasInitialWeight ? Number(form.initial_weight_kg) : null;
            }

            return body;
        },

        /** Map a server field to the step that shows it, so the farmer lands on the problem. */
        stepForField(field) {
            const index = this.visibleSteps.findIndex((step) => step.fields.some((name) => field === name || field.startsWith(`${name}.`)));

            return index === -1 ? 0 : index;
        },

        async submit() {
            if (this.saving) {
                return;
            }

            if (!this.isCreate) {
                if (!this.validateStep('all')) {
                    this.focusFirstError();

                    return;
                }
            } else {
                for (const [index, step] of this.visibleSteps.entries()) {
                    if (!this.validateStep(step.key)) {
                        this.step = index;
                        this.focusFirstError();

                        return;
                    }
                }
            }

            this.saving = true;
            this.savingLabel = 'Menyimpan data…';

            if (!(await this.ensureBreed())) {
                this.saving = false;
                this.step = 0;
                this.focusFirstError();

                return;
            }

            try {
                const response = this.isCreate
                    ? await api.post('animals', this.payload())
                    : await api.put(`animals/${this.animalId}`, this.payload());
                const animal = response.data;
                let message = response.message;

                if (this.isCreate) {
                    message = await this.uploadPhotos(animal, message);
                }

                this.original = JSON.stringify(this.payload());

                if (this.isCreate) {
                    this.created = animal;
                    this.photoNote = message.replace(response.message ?? '', '').trim();
                    this.saving = false;
                    this.scrollTop();

                    return;
                }

                setFlash(message);
                window.location.assign(animal.admin_url);
            } catch (error) {
                this.saving = false;

                if (error.isValidation) {
                    this.errors = { ...error.fieldErrors };
                    const first = Object.keys(this.errors)[0];

                    this.openExtraOnError();

                    if (this.isCreate && first) {
                        this.step = this.stepForField(first);
                    }

                    notify.error('Ada isian yang perlu diperbaiki. Lihat tulisan merah.');
                    this.focusFirstError();
                }
            }
        },

        /** Upload the photos picked in step 4 (best effort: the animal is already saved). */
        async uploadPhotos(animal, message) {
            const element = document.getElementById('animal-photo-picker');
            const picker = element ? Alpine.$data(element) : null;

            for (let waited = 0; picker?.processing > 0 && waited < 20000; waited += 250) {
                await new Promise((resolve) => setTimeout(resolve, 250));
            }

            const items = picker?.items?.filter((item) => item.file) ?? [];

            if (!items.length) {
                return message;
            }

            this.savingLabel = `Mengunggah ${items.length} foto…`;
            const formData = new FormData();
            items.forEach((item) => formData.append('photos[]', item.file));

            try {
                const uploaded = await api.upload(`animals/${animal.id}/photos`, formData, { silent: true });
                const coverIndex = items.findIndex((item) => item.isCover);

                if (coverIndex > 0 && uploaded.data?.[coverIndex]) {
                    await api.patch(`animals/${animal.id}/photos/${uploaded.data[coverIndex].id}/cover`, {}, { silent: true });
                }

                return `${message} ${items.length} foto sedang diproses.`;
            } catch {
                return `${message} Tapi foto gagal diunggah. Silakan unggah lagi di tab Foto.`;
            }
        },

        cancel() {
            window.location.assign(this.isCreate ? this.config.listUrl : this.config.showUrl);
        },

        /** Short live summary for the desktop side panel. */
        summaryRows() {
            const keep = ['Jenis', 'Nomor ternak', 'Nama', 'Ras', 'Jenis kelamin', 'Harga', 'Berat awal'];

            return this.reviewRows()
                .filter((row) => keep.includes(row.label))
                .map((row) => {
                    if (row.label === 'Jenis' && !this.form.species) {
                        return { ...row, value: 'Belum dipilih' };
                    }

                    // "Belum diisi (tampil "Hubungi kami")" is too long for the narrow panel.
                    return { ...row, value: row.value.replace(/\s*\(.*\)$/, '') };
                });
        },

        reviewRows() {
            const form = this.form;
            const genders = this.config.options?.genders ?? {};

            return [
                { label: 'Jenis', value: this.speciesLabel },
                { label: 'Nomor ternak', value: String(form.tag_number).trim().toUpperCase() || '–' },
                { label: 'Nama', value: String(form.name).trim() || 'Tanpa nama' },
                { label: 'Ras', value: this.breedName || '–' },
                { label: 'Jenis kelamin', value: genders[form.gender] ?? '–' },
                { label: 'Tanggal lahir', value: form.birth_date ? `${formatDateLong(form.birth_date)}${form.birth_date_is_estimate ? ' (perkiraan)' : ''}` : 'Tidak diketahui' },
                { label: 'Masuk kandang', value: form.arrived_at ? formatDateLong(form.arrived_at) : '–' },
                { label: 'Harga', value: this.priceSummary },
                { label: 'Berat awal', value: this.hasInitialWeight ? kg(Number(form.initial_weight_kg)) : 'Belum ditimbang' },
                { label: 'Tampil di website', value: form.is_published ? 'Ya' : 'Tidak (disembunyikan)' },
                { label: 'Qurban', value: this.qurbanSummary },
            ];
        },
    }));
}
