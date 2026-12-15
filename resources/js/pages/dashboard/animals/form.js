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
    { key: 'identity', title: 'Jenis & nomor', fields: ['species', 'tag_number', 'name'] },
    { key: 'traits', title: 'Ciri-ciri', fields: ['breed_id', 'gender', 'birth_date', 'arrived_at', 'coat_color', 'details'] },
    { key: 'price', title: 'Harga & berat', fields: ['price_min', 'price_max', 'initial_weight_kg', 'description', 'is_published', 'qurban_override'] },
    { key: 'photos', title: 'Foto', fields: ['photos'] },
    { key: 'review', title: 'Periksa', fields: [] },
];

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

        // Breed combobox
        breeds: [],
        breedsLoading: false,
        breedsError: false,
        breedQuery: '',
        breedOpen: false,
        breedActive: 0,
        addingBreed: false,

        async init() {
            this.animalId = this.config.animalId ?? null;
            this.mode = this.animalId ? 'edit' : 'create';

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
        get selectedBreed() {
            return this.breeds.find((breed) => breed.id === this.form.breed_id) ?? null;
        },
        get filteredBreeds() {
            const term = this.breedQuery.trim().toLowerCase();

            return term ? this.breeds.filter((breed) => breed.name.toLowerCase().includes(term)) : this.breeds;
        },
        get canAddBreed() {
            const term = this.breedQuery.trim();

            return term.length >= 2 && !this.breeds.some((breed) => breed.name.toLowerCase() === term.toLowerCase());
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
            this.breedQuery = '';
            this.form.details = emptyDetails(species);
            delete this.errors.species;
            this.loadBreeds();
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
                await this.loadBreeds();
                this.original = JSON.stringify(this.payload());
                this.ready = true;
            } catch (error) {
                this.loadError = error.status === 404 ? 'Ternak ini tidak ditemukan. Mungkin sudah dihapus.' : 'Data ternak gagal dimuat.';
            }
        },

        async loadBreeds() {
            if (!this.form.species) {
                this.breeds = [];

                return;
            }

            this.breedsLoading = true;
            this.breedsError = false;

            try {
                const { data } = await api.get('breeds', { species: this.form.species }, { silent: true });
                this.breeds = data;
            } catch {
                this.breedsError = true;
            } finally {
                this.breedsLoading = false;
            }
        },

        openBreeds() {
            this.breedOpen = true;
            this.breedActive = 0;
        },

        pickBreed(breed) {
            this.form.breed_id = breed.id;
            this.breedQuery = '';
            this.breedOpen = false;
            delete this.errors.breed_id;
        },

        onBreedKey(event) {
            const max = this.filteredBreeds.length + (this.canAddBreed ? 1 : 0) - 1;

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                this.breedOpen = true;
                this.breedActive = Math.min(max, this.breedActive + 1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                this.breedActive = Math.max(0, this.breedActive - 1);
            } else if (event.key === 'Enter') {
                event.preventDefault();
                const breed = this.filteredBreeds[this.breedActive];
                breed ? this.pickBreed(breed) : this.canAddBreed && this.addBreed();
            } else if (event.key === 'Escape') {
                this.breedOpen = false;
            }
        },

        async addBreed() {
            const name = this.breedQuery.trim();

            if (!name || this.addingBreed) {
                return;
            }

            this.addingBreed = true;

            try {
                const response = await api.post('breeds', { species: this.form.species, name });
                if (!this.breeds.some((breed) => breed.id === response.data.id)) {
                    this.breeds = [...this.breeds, response.data].sort((a, b) => a.name.localeCompare(b.name, 'id'));
                }
                this.pickBreed(response.data);
                notify.success(response.message);
            } catch (error) {
                if (error.isValidation) {
                    this.errors.breed_id = error.fieldErrors?.name ?? error.message;
                }
            } finally {
                this.addingBreed = false;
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

            if (key === 'traits' || key === 'all') {
                if (!form.breed_id) errors.breed_id = 'Pilih ras ternak.';
                if (!form.gender) errors.gender = 'Pilih jenis kelamin.';
                if (!form.arrived_at) errors.arrived_at = 'Tanggal masuk kandang wajib diisi.';
                if (form.arrived_at && form.arrived_at > today()) errors.arrived_at = 'Tanggal masuk kandang tidak boleh setelah hari ini.';
                if (form.birth_date && form.birth_date > today()) errors.birth_date = 'Tanggal lahir tidak boleh setelah hari ini.';
                if (form.birth_date && form.arrived_at && form.arrived_at < form.birth_date) errors.arrived_at = 'Tanggal masuk kandang tidak boleh sebelum tanggal lahir.';
            }

            if (key === 'price' || key === 'all') {
                if (form.price_min !== null && form.price_max !== null && form.price_max < form.price_min) {
                    errors.price_max = 'Harga tertinggi tidak boleh lebih kecil dari harga terendah.';
                }
                const weight = Number(form.initial_weight_kg);
                if (this.isCreate && form.initial_weight_kg !== '' && (weight < 1 || weight > this.maxWeight)) {
                    errors.initial_weight_kg = `Berat ${this.speciesLabel.toLowerCase()} antara 1 sampai ${this.maxWeight} kg.`;
                }
            }

            this.errors = key === 'all' ? errors : { ...this.withoutStepErrors(key), ...errors };

            return Object.keys(errors).length === 0;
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

        scrollTop() {
            this.$nextTick(() => this.$root.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' }));
        },

        focusFirstError() {
            this.$nextTick(() => this.$root.querySelector('[aria-invalid="true"], [data-error]:not([hidden])')?.scrollIntoView({ block: 'center' }));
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
                body.initial_weight_kg = form.initial_weight_kg === '' ? null : Number(form.initial_weight_kg);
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
                setFlash(message);
                window.location.assign(animal.admin_url);
            } catch (error) {
                this.saving = false;

                if (error.isValidation) {
                    this.errors = { ...error.fieldErrors };
                    const first = Object.keys(this.errors)[0];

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
                return `${message} Tapi foto gagal diunggah — silakan unggah lagi di tab Foto.`;
            }
        },

        cancel() {
            window.location.assign(this.isCreate ? this.config.listUrl : this.config.showUrl);
        },

        reviewRows() {
            const form = this.form;
            const genders = this.config.options?.genders ?? {};

            return [
                { label: 'Jenis', value: this.speciesLabel },
                { label: 'Nomor ternak', value: String(form.tag_number).trim().toUpperCase() || '–' },
                { label: 'Nama', value: String(form.name).trim() || 'Tanpa nama' },
                { label: 'Ras', value: this.selectedBreed?.name ?? '–' },
                { label: 'Jenis kelamin', value: genders[form.gender] ?? '–' },
                { label: 'Tanggal lahir', value: form.birth_date ? `${formatDateLong(form.birth_date)}${form.birth_date_is_estimate ? ' (perkiraan)' : ''}` : 'Tidak diketahui' },
                { label: 'Masuk kandang', value: form.arrived_at ? formatDateLong(form.arrived_at) : '–' },
                { label: 'Harga', value: this.priceSummary },
                { label: 'Berat awal', value: form.initial_weight_kg !== '' ? kg(Number(form.initial_weight_kg)) : 'Belum ditimbang' },
                { label: 'Tampil di website', value: form.is_published ? 'Ya' : 'Tidak (disembunyikan)' },
                { label: 'Qurban', value: this.qurbanSummary },
            ];
        },
    }));
}
