import { api } from '../../lib/api';
import { downscaleImage } from '../../lib/image';
import { notify } from '../../lib/notify';

/**
 * Settings page (data-page="dashboard/settings").
 * GET /api/v1/settings once, then each tab saves itself with PUT /api/v1/settings/{group}.
 * Logo: POST/DELETE /api/v1/settings/logo. Featured picker: GET /api/v1/settings/featured-animals?q=
 */

/** Editable keys per group (mirror of App\Enums\SettingsGroup::keys()). */
const GROUP_KEYS = {
    profil: ['farm_name', 'farm_tagline', 'about_title', 'about_description'],
    kontak: ['whatsapp', 'address', 'google_maps_url', 'instagram_url', 'contact_phone', 'contact_email', 'opening_hours'],
    beranda: [
        'hero_eyebrow',
        'hero_title',
        'hero_description',
        'home_show_hero',
        'home_show_traceability',
        'home_show_featured',
        'home_show_care_story',
        'home_show_contact',
        'home_featured_animal_ids',
    ],
    'alamat-web-qr': ['public_url'],
    booking: ['booking_requests_enabled'],
};

const MAX_FEATURED = 9;
const MAX_LOGO_MB = 2;

const pick = (source, keys) => Object.fromEntries(keys.map((key) => [key, source?.[key] ?? (key === 'home_featured_animal_ids' ? [] : null)]));
const normaliseBaseUrl = (value) => String(value ?? '').trim().replace(/\/+$/, '').toLowerCase();

export default function init(Alpine) {
    Alpine.data('settingsPage', () => ({
        loading: true,
        loadError: false,
        values: {},
        forms: Object.fromEntries(Object.entries(GROUP_KEYS).map(([group, keys]) => [group, pick({}, keys)])),
        snapshots: {},
        errors: { profil: {}, kontak: {}, beranda: {}, 'alamat-web-qr': {}, booking: {}, logo: null },
        saving: { profil: false, kontak: false, beranda: false, 'alamat-web-qr': false, booking: false },

        featured: [],
        featuredError: '',
        candidates: [],
        candidateQuery: '',
        candidatesLoaded: false,
        searchingCandidates: false,
        candidateRequest: null,

        logoPreview: null,
        uploadingLogo: false,

        init() {
            this.load();

            window.addEventListener('beforeunload', (event) => {
                if (Object.keys(GROUP_KEYS).some((group) => this.isDirty(group))) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            });
        },

        async load() {
            this.loading = true;
            this.loadError = false;

            try {
                const response = await api.get('settings', null, { silent: true });
                this.values = response.data;
                Object.keys(GROUP_KEYS).forEach((group) => this.resetForm(group));
            } catch (error) {
                this.loadError = !error.isAbort;
            } finally {
                this.loading = false;
            }
        },

        resetForm(group) {
            this.forms[group] = pick(this.values[group], GROUP_KEYS[group]);
            this.snapshots[group] = JSON.stringify(this.forms[group]);
            this.errors[group] = {};

            if (group === 'beranda') {
                this.featured = [...(this.values.beranda?.featured_animals ?? [])];
                this.featuredError = '';
            }
        },

        isDirty(group) {
            return this.snapshots[group] !== undefined && JSON.stringify(this.forms[group]) !== this.snapshots[group];
        },

        async save(group, extra = {}) {
            if (this.saving[group]) {
                return;
            }

            this.saving[group] = true;
            this.errors[group] = {};

            if (group === 'beranda') {
                this.featuredError = '';
            }

            try {
                const response = await api.put(`settings/${group}`, { ...this.forms[group], ...extra });
                this.values[group] = response.data;
                this.resetForm(group);
                notify.success(response.message ?? 'Perubahan sudah disimpan.');
            } catch (error) {
                if (error.isValidation) {
                    this.errors[group] = error.fieldErrors;

                    if (group === 'beranda') {
                        this.featuredError = Object.entries(error.fieldErrors)
                            .filter(([field]) => field.startsWith('home_featured_animal_ids'))
                            .map(([, message]) => message)[0] ?? '';
                    }

                    notify.error('Ada isian yang perlu diperbaiki. Lihat tulisan merah.');
                    this.$nextTick(() => this.$root.querySelector('[role="tabpanel"]:not([hidden]) [aria-invalid="true"]')?.focus());
                }
            } finally {
                this.saving[group] = false;
            }
        },

        /* ---------- Alamat web & QR ---------- */

        get previewQrUrl() {
            const sample = this.values['alamat-web-qr']?.sample_qr_url ?? '';
            const code = sample.split('/q/').pop() || 'Q001';
            const base = normaliseBaseUrl(this.forms['alamat-web-qr'].public_url) || this.values['alamat-web-qr']?.effective_public_url || '';

            return `${base}/q/${code}`;
        },

        async savePublicUrl() {
            const current = this.values['alamat-web-qr']?.public_url;
            const next = this.forms['alamat-web-qr'].public_url;

            if (!current || normaliseBaseUrl(current) === normaliseBaseUrl(next)) {
                return this.save('alamat-web-qr');
            }

            const tags = this.values['alamat-web-qr']?.qr_tags_count ?? 0;
            const confirmed = await this.$store.confirm.ask({
                title: 'Ganti alamat website?',
                message: 'Semua QR yang sudah ditempel di kandang akan membuka alamat baru ini. Pastikan alamat baru sudah bisa dibuka.',
                confirmText: 'Ya, ganti alamat',
                cancelText: 'Batal',
                tone: 'danger',
                details: [
                    { label: 'Alamat lama', value: current },
                    { label: 'Alamat baru', value: normaliseBaseUrl(next) },
                    { label: 'QR yang sudah dibuat', value: `${tags} QR` },
                ],
            });

            if (confirmed) {
                await this.save('alamat-web-qr', { confirm_change: true });
            }
        },

        /* ---------- Featured animals ---------- */

        get availableCandidates() {
            const chosen = new Set(this.featured.map((animal) => animal.id));

            return this.candidates.filter((animal) => !chosen.has(animal.id));
        },

        syncFeaturedIds() {
            this.forms.beranda.home_featured_animal_ids = this.featured.map((animal) => animal.id);
        },

        addFeatured(animal) {
            if (this.featured.length >= MAX_FEATURED) {
                notify.warn(`Paling banyak ${MAX_FEATURED} ternak unggulan.`);

                return;
            }

            this.featured.push(animal);
            this.syncFeaturedIds();
        },

        removeFeatured(id) {
            this.featured = this.featured.filter((animal) => animal.id !== id);
            this.syncFeaturedIds();
        },

        moveFeatured(index, direction) {
            const target = index + direction;

            if (target < 0 || target >= this.featured.length) {
                return;
            }

            const next = [...this.featured];
            [next[index], next[target]] = [next[target], next[index]];
            this.featured = next;
            this.syncFeaturedIds();
        },

        async searchCandidates() {
            this.candidateRequest?.abort();
            this.candidateRequest = new AbortController();
            this.searchingCandidates = true;

            try {
                const response = await api.get(
                    'settings/featured-animals',
                    { q: this.candidateQuery.trim() || null },
                    { silent: true, signal: this.candidateRequest.signal },
                );
                this.candidates = response.data;
                this.candidatesLoaded = true;
                this.searchingCandidates = false;
            } catch (error) {
                if (!error.isAbort) {
                    this.searchingCandidates = false;
                    notify.error('Daftar ternak gagal dimuat. Coba ketik lagi.');
                }
            }
        },

        /* ---------- Logo ---------- */

        async uploadLogo(event) {
            const original = event.target.files?.[0];
            event.target.value = '';
            this.errors.logo = null;

            if (!original) {
                return;
            }

            if (!/^image\/(png|jpe?g|webp)$/.test(original.type)) {
                this.errors.logo = 'Logo harus berupa gambar JPG, PNG, atau WebP.';

                return;
            }

            this.uploadingLogo = true;
            const file = await downscaleImage(original, { maxSize: 800 }).catch(() => original);

            if (file.size > MAX_LOGO_MB * 1024 * 1024) {
                this.errors.logo = `Ukuran logo paling besar ${MAX_LOGO_MB} MB.`;
                this.uploadingLogo = false;

                return;
            }

            this.logoPreview = URL.createObjectURL(file);
            const formData = new FormData();
            formData.append('logo', file, original.name);

            try {
                const response = await api.upload('settings/logo', formData);
                this.values.profil = { ...this.values.profil, logo_url: response.data.logo_url };
                notify.success(response.message ?? 'Logo sudah diganti.');
            } catch (error) {
                if (error.isValidation) {
                    this.errors.logo = error.fieldErrors.logo ?? 'Logo gagal diunggah.';
                }
            } finally {
                URL.revokeObjectURL(this.logoPreview);
                this.logoPreview = null;
                this.uploadingLogo = false;
            }
        },

        async removeLogo() {
            const confirmed = await this.$store.confirm.ask({
                title: 'Hapus logo?',
                message: 'Website akan kembali memakai logo bawaan. Anda bisa memasang logo lagi kapan saja.',
                confirmText: 'Ya, hapus logo',
                tone: 'danger',
            });

            if (!confirmed) {
                return;
            }

            this.uploadingLogo = true;

            try {
                const response = await api.delete('settings/logo');
                this.values.profil = { ...this.values.profil, logo_url: null };
                notify.success(response.message ?? 'Logo sudah dihapus.');
            } finally {
                this.uploadingLogo = false;
            }
        },
    }));
}
