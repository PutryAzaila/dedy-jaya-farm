import { api } from '../../../../lib/api';
import { notify } from '../../../../lib/notify';
import * as fmt from '../../../../lib/format';

/** Category picker content (labels match App\Enums\HealthCategory). */
export const HEALTH_CATEGORIES = [
    { value: 'vaccination', label: 'Vaksinasi', icon: 'syringe', hint: 'Cegah penyakit (PMK, LSD, SE)' },
    { value: 'deworming', label: 'Obat cacing', icon: 'leaf', hint: 'Rutin 3–4 bulan sekali' },
    { value: 'vitamin', label: 'Vitamin', icon: 'sparkles', hint: 'Suntik atau minum vitamin' },
    { value: 'care', label: 'Perawatan', icon: 'heart-pulse', hint: 'Kuku, mandi, cukur' },
    { value: 'medication', label: 'Pengobatan', icon: 'cash', hint: 'Obat luka, antibiotik' },
    { value: 'illness', label: 'Sakit / pemeriksaan', icon: 'alert', hint: 'Gejala, periksa dokter hewan' },
];

/** Quick title suggestions per category (tap to fill). */
export const TITLE_SUGGESTIONS = {
    vaccination: ['Vaksin PMK', 'Vaksin LSD', 'Vaksin SE', 'Vaksin Anthrax'],
    deworming: ['Obat cacing'],
    vitamin: ['Vitamin B kompleks', 'Vitamin ADE', 'Vitamin & mineral'],
    care: ['Potong kuku', 'Mandi & sikat', 'Cukur bulu', 'Bersihkan kandang'],
    medication: ['Obat luka', 'Antibiotik', 'Obat kembung', 'Obat mata'],
    illness: ['Pemeriksaan dokter hewan', 'Tidak mau makan', 'Diare', 'Demam'],
};

/** Quick "next time" offsets for schedules: days, or 'Nm' calendar months (fmt.quickDateIso). */
export const SCHEDULE_PRESETS = [
    { label: 'Besok', offset: 1 },
    { label: '1 minggu lagi', offset: 7 },
    { label: '1 bulan lagi', offset: '1m' },
    { label: '3 bulan lagi', offset: '3m' },
    { label: '6 bulan lagi', offset: '6m' },
];

export function categoryIcon(value) {
    return HEALTH_CATEGORIES.find((category) => category.value === value)?.icon ?? 'syringe';
}

/**
 * Health record form part (create done / schedule, and edit). The host must provide
 * `healthTarget()` returning the animal {id, display_name}.
 */
export function healthFormPart({ mode = 'done' } = {}) {
    return {
        categories: HEALTH_CATEGORIES,
        schedulePresets: SCHEDULE_PRESETS,
        hform: emptyForm(mode),
        herrors: {},
        hsaving: false,
        hmore: false,
        hediting: null,

        resetHealthForm({ mode: nextMode = 'done', record = null } = {}) {
            this.hediting = record;
            this.herrors = {};
            this.hform = record
                ? {
                      type: record.is_open ? 'scheduled' : 'done',
                      category: record.category.value,
                      title: record.title,
                      performed_at: record.performed_at ?? '',
                      scheduled_for: record.scheduled_for ?? '',
                      next_scheduled_for: '',
                      product_or_dose: record.product_or_dose ?? '',
                      vet_name: record.vet_name ?? '',
                      cost: record.cost ?? null,
                      description: record.description ?? '',
                      skip_reason: record.skip_reason ?? '',
                      is_public: record.is_public,
                      youtube_url: record.youtube_url ?? '',
                  }
                : emptyForm(nextMode);
            this.hmore = Boolean(record && (record.product_or_dose || record.vet_name || record.cost || record.description || record.youtube_url));
        },

        get titleSuggestions() {
            return TITLE_SUGGESTIONS[this.hform.category] ?? [];
        },

        get isScheduling() {
            return this.hform.type === 'scheduled';
        },

        get hsubmitLabel() {
            if (this.hediting) {
                return 'Simpan perubahan';
            }

            return this.isScheduling ? 'Simpan jadwal' : 'Simpan catatan';
        },

        setHealthType(type) {
            this.hform.type = type;
            this.herrors = {};

            if (type === 'scheduled' && !this.hform.scheduled_for) {
                this.hform.scheduled_for = fmt.todayIso(7);
            }

            if (type === 'done' && !this.hform.performed_at) {
                this.hform.performed_at = fmt.todayIso();
            }
        },

        setCategory(value) {
            const previousSuggestions = TITLE_SUGGESTIONS[this.hform.category] ?? [];
            this.hform.category = value;

            if (!this.hform.title || previousSuggestions.includes(this.hform.title)) {
                this.hform.title = TITLE_SUGGESTIONS[value]?.[0] ?? '';
            }

            this.herrors.category = null;
        },

        scheduleIn(offset, field = 'scheduled_for') {
            this.hform[field] = fmt.quickDateIso(offset);
            this.herrors[field] = null;
        },

        isPresetActive(offset, field = 'scheduled_for') {
            return this.hform[field] === fmt.quickDateIso(offset);
        },

        validateHealth() {
            const errors = {};
            const today = fmt.todayIso();
            const editingStatus = this.hediting?.status?.value ?? null;

            if (!this.hform.category) {
                errors.category = 'Pilih jenis catatan kesehatan.';
            }

            if (!this.hform.title.trim()) {
                errors.title = 'Isi nama kegiatan, contoh: Vaksin PMK.';
            }

            const needsPerformed = this.hediting ? editingStatus === 'done' : !this.isScheduling;
            const needsScheduled = this.hediting ? Boolean(this.hediting.is_open) : this.isScheduling;

            if (needsPerformed && !this.hform.performed_at) {
                errors.performed_at = 'Isi tanggal kegiatan dilakukan.';
            } else if (needsPerformed && this.hform.performed_at > today) {
                errors.performed_at = 'Tanggal dilakukan tidak boleh setelah hari ini. Untuk rencana, pilih "Jadwalkan".';
            }

            if (needsScheduled && !this.hform.scheduled_for) {
                errors.scheduled_for = 'Isi tanggal jadwal.';
            } else if (needsScheduled && this.hform.scheduled_for < today && this.hform.scheduled_for !== this.hediting?.scheduled_for) {
                errors.scheduled_for = 'Tanggal jadwal tidak boleh sebelum hari ini.';
            }

            if (!this.hediting && !this.isScheduling && this.hform.next_scheduled_for && this.hform.next_scheduled_for <= today) {
                errors.next_scheduled_for = 'Jadwal berikutnya harus setelah hari ini.';
            }

            this.herrors = errors;

            return Object.keys(errors).length === 0;
        },

        healthPayload() {
            const form = this.hform;
            const details = {
                category: form.category,
                title: form.title.trim(),
                description: form.description.trim() || null,
                product_or_dose: form.product_or_dose.trim() || null,
                vet_name: form.vet_name.trim() || null,
                cost: form.cost === '' ? null : form.cost,
                is_public: Boolean(form.is_public),
                youtube_url: form.youtube_url.trim() || null,
            };

            if (this.hediting) {
                const status = this.hediting.status.value;

                if (status === 'done') {
                    details.performed_at = form.performed_at;
                } else if (this.hediting.is_open) {
                    details.scheduled_for = form.scheduled_for;
                } else if (status === 'skipped' && form.skip_reason.trim()) {
                    details.skip_reason = form.skip_reason.trim();
                }

                return details;
            }

            if (this.isScheduling) {
                return { ...details, type: 'scheduled', scheduled_for: form.scheduled_for, cost: null };
            }

            return { ...details, type: 'done', performed_at: form.performed_at, next_scheduled_for: form.next_scheduled_for || null };
        },

        /** Create or update; returns the API response or null. */
        async saveHealth() {
            const animal = this.healthTarget?.();

            if (!animal || this.hsaving || !this.validateHealth()) {
                return null;
            }

            this.hsaving = true;

            try {
                return this.hediting
                    ? await api.patch(`health-records/${this.hediting.id}`, this.healthPayload())
                    : await api.post(`animals/${animal.id}/health-records`, this.healthPayload());
            } catch (error) {
                if (error.isValidation) {
                    this.herrors = error.fieldErrors;

                    if (error.fieldErrors.animal) {
                        notify.error(error.fieldErrors.animal);
                    }
                }

                return null;
            } finally {
                this.hsaving = false;
            }
        },

        /** Soft delete with an "Urungkan" toast. */
        async deleteHealth(record, onChange) {
            const confirmed = await this.$store.confirm.ask({
                title: 'Hapus catatan kesehatan ini?',
                message: 'Catatan akan hilang dari riwayat ternak dan website. Anda masih bisa mengurungkan sesaat setelahnya.',
                confirmText: 'Ya, hapus',
                tone: 'danger',
                details: [
                    { label: 'Kegiatan', value: record.title },
                    { label: 'Tanggal', value: fmt.formatDateLong(record.date) },
                ],
            });

            if (!confirmed) {
                return false;
            }

            try {
                const response = await api.delete(`health-records/${record.id}`);
                await onChange?.();
                this.$store.toast.push({
                    message: response?.message ?? 'Catatan dihapus.',
                    tone: 'info',
                    action: {
                        label: 'Urungkan',
                        handler: async () => {
                            const restored = await api.post(`health-records/${record.id}/restore`).catch(() => null);

                            if (restored) {
                                notify.success(restored.message ?? 'Catatan dikembalikan.');
                                await onChange?.();
                            }
                        },
                    },
                });

                return true;
            } catch {
                return false;
            }
        },
    };
}

function emptyForm(mode) {
    return {
        type: mode,
        category: 'vaccination',
        title: TITLE_SUGGESTIONS.vaccination[0],
        performed_at: fmt.todayIso(),
        scheduled_for: mode === 'scheduled' ? fmt.todayIso(7) : '',
        next_scheduled_for: '',
        product_or_dose: '',
        vet_name: '',
        cost: null,
        description: '',
        skip_reason: '',
        is_public: true,
        youtube_url: '',
    };
}
