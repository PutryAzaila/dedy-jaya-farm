import { api } from '../../../../lib/api';
import { notify } from '../../../../lib/notify';
import { downscaleImage } from '../../../../lib/image';
import * as fmt from '../../../../lib/format';

/** A jump of more than this share vs the last weighing asks "are you sure?". */
const SUSPICIOUS_CHANGE = 0.25;

/** "32,5" / "32.5" → 32.5 ; '' → null */
export function parseWeight(value) {
    const text = String(value ?? '').trim().replace(/\s+/g, '').replace(',', '.');

    if (text === '') {
        return null;
    }

    const number = Number(text);

    return Number.isFinite(number) ? number : NaN;
}

/** +2,5 kg / −1 kg / 0 kg with a tone for badges. */
export function changeLabel(change) {
    if (change === null || change === undefined) {
        return null;
    }

    const value = Number(change);

    if (value > 0) {
        return { text: `Naik ${fmt.kg(value)}`, short: `+${fmt.kg(value)}`, tone: 'success' };
    }

    if (value < 0) {
        return { text: `Turun ${fmt.kg(Math.abs(value))}`, short: `−${fmt.kg(Math.abs(value))}`, tone: 'danger' };
    }

    return { text: 'Sama seperti sebelumnya', short: '±0 kg', tone: 'neutral' };
}

/**
 * Weighing form part (create + correct). The host must provide `weighTarget()` returning the
 * animal summary {id, display_name, current_weight_kg, last_weighed_at, max_weight_kg}.
 */
export function weightFormPart() {
    return {
        wform: { weighed_at: fmt.todayIso(), weight_kg: '', note: '', youtube_url: '' },
        wphoto: { file: null, url: null, existingUrl: null, remove: false, processing: false },
        werrors: {},
        wsaving: false,
        wmore: false,
        wediting: null,

        resetWeightForm(record = null) {
            this.wediting = record;
            this.werrors = {};
            this.wmore = Boolean(record && (record.note || record.youtube_url || record.photo));
            this.wform = {
                weighed_at: record?.weighed_at ?? fmt.todayIso(),
                weight_kg: record ? Number(record.weight_kg) : '',
                note: record?.note ?? '',
                youtube_url: record?.youtube_url ?? '',
            };
            this.clearWeightPhoto();
            this.wphoto.existingUrl = record?.photo?.url ?? null;
        },

        get wparsed() {
            return parseWeight(this.wform.weight_kg);
        },

        /** Live comparison with the last weighing (create mode only). */
        get wdiff() {
            const animal = this.weighTarget?.();
            const weight = this.wparsed;

            if (this.wediting || !animal?.current_weight_kg || !Number.isFinite(weight) || weight === null) {
                return null;
            }

            return changeLabel(Math.round((weight - animal.current_weight_kg) * 100) / 100);
        },

        async pickWeightPhoto(event) {
            const file = event.target.files?.[0];
            event.target.value = '';

            if (!file) {
                return;
            }

            if (file.size > 15 * 1024 * 1024) {
                notify.warn('Foto terlalu besar (maks 15 MB). Pilih foto lain.');

                return;
            }

            this.wphoto.processing = true;
            const small = await downscaleImage(file, { maxSize: 1600 });
            this.clearWeightPhoto();
            this.wphoto.file = small;
            this.wphoto.url = URL.createObjectURL(small);
            this.wphoto.remove = false;
            this.wphoto.processing = false;
        },

        clearWeightPhoto() {
            if (this.wphoto.url) {
                URL.revokeObjectURL(this.wphoto.url);
            }

            this.wphoto.file = null;
            this.wphoto.url = null;
        },

        async removeExistingWeightPhoto() {
            const confirmed = await this.$store.confirm.ask({
                title: 'Hapus foto timbangan?',
                message: 'Foto dihapus dari catatan ini saat Anda menekan Simpan.',
                confirmText: 'Ya, hapus foto',
                tone: 'danger',
            });

            if (!confirmed) {
                return;
            }

            this.wphoto.existingUrl = null;
            this.wphoto.remove = true;
        },

        validateWeight() {
            const animal = this.weighTarget?.();
            const weight = this.wparsed;
            const errors = {};

            if (weight === null) {
                errors.weight_kg = 'Isi bobot ternak dalam kg.';
            } else if (Number.isNaN(weight)) {
                errors.weight_kg = 'Bobot harus berupa angka, contoh 315 atau 32,5.';
            } else if (weight < 1) {
                errors.weight_kg = 'Bobot paling sedikit 1 kg.';
            } else if (animal?.max_weight_kg && weight > animal.max_weight_kg) {
                errors.weight_kg = `Bobot paling berat ${animal.max_weight_kg} kg. Periksa lagi angkanya.`;
            }

            if (!this.wform.weighed_at) {
                errors.weighed_at = 'Isi tanggal timbang.';
            } else if (this.wform.weighed_at > fmt.todayIso()) {
                errors.weighed_at = 'Tanggal timbang tidak boleh setelah hari ini.';
            }

            this.werrors = errors;

            return Object.keys(errors).length === 0;
        },

        /** Ask before saving a weight that jumped a lot (typo guard: 32 vs 320). */
        async confirmSuspiciousWeight() {
            const animal = this.weighTarget?.();
            const weight = this.wparsed;

            if (this.wediting || !animal?.current_weight_kg) {
                return true;
            }

            const ratio = Math.abs(weight - animal.current_weight_kg) / animal.current_weight_kg;

            if (ratio <= SUSPICIOUS_CHANGE) {
                return true;
            }

            return this.$store.confirm.ask({
                title: 'Bobotnya berubah banyak. Sudah benar?',
                message: 'Periksa lagi angka di timbangan. Kalau sudah benar, lanjutkan simpan.',
                confirmText: 'Ya, angkanya benar',
                cancelText: 'Periksa lagi',
                details: [
                    { label: 'Timbang terakhir', value: `${fmt.kg(animal.current_weight_kg)} (${fmt.formatDate(animal.last_weighed_at)})` },
                    { label: 'Yang diisi', value: fmt.kg(weight) },
                ],
            });
        },

        /**
         * Create or update; returns the API response ({data, message}) or null when not saved.
         */
        async saveWeight() {
            const animal = this.weighTarget?.();

            if (!animal || this.wsaving || !this.validateWeight() || !(await this.confirmSuspiciousWeight())) {
                return null;
            }

            this.wsaving = true;
            const fields = {
                weighed_at: this.wform.weighed_at,
                weight_kg: String(this.wparsed),
                note: this.wform.note.trim() || null,
                youtube_url: this.wform.youtube_url.trim() || null,
            };

            try {
                const path = this.wediting ? `weights/${this.wediting.id}` : `animals/${animal.id}/weights`;
                let response;

                if (this.wphoto.file) {
                    const body = new FormData();
                    Object.entries(fields).forEach(([key, value]) => body.append(key, value ?? ''));
                    body.append('photo', this.wphoto.file);
                    response = await api.upload(path, body, { method: this.wediting ? 'PATCH' : 'POST' });
                } else if (this.wediting) {
                    response = await api.patch(path, { ...fields, remove_photo: this.wphoto.remove });
                } else {
                    response = await api.post(path, fields);
                }

                return response;
            } catch (error) {
                if (error.isValidation) {
                    this.werrors = error.fieldErrors;

                    if (error.fieldErrors.animal) {
                        notify.error(error.fieldErrors.animal);
                    }
                } else if (!error.status || error.status < 500) {
                    if (error.status === 404) {
                        notify.error('Data ternak ini sudah tidak ada. Muat ulang halaman.');
                    }
                }

                return null;
            } finally {
                this.wsaving = false;
            }
        },

        /** Soft delete with an "Urungkan" toast. onChange runs after delete and after undo. */
        async deleteWeight(record, onChange) {
            const confirmed = await this.$store.confirm.ask({
                title: 'Hapus catatan timbang ini?',
                message: 'Catatan akan hilang dari riwayat dan grafik. Anda masih bisa mengurungkan sesaat setelahnya.',
                confirmText: 'Ya, hapus',
                tone: 'danger',
                details: [
                    { label: 'Tanggal', value: fmt.formatDateLong(record.weighed_at) },
                    { label: 'Bobot', value: fmt.kg(record.weight_kg) },
                ],
            });

            if (!confirmed) {
                return false;
            }

            try {
                const response = await api.delete(`weights/${record.id}`);
                await onChange?.();
                this.$store.toast.push({
                    message: response?.message ?? 'Catatan timbang dihapus.',
                    tone: 'info',
                    action: {
                        label: 'Urungkan',
                        handler: async () => {
                            const restored = await api.post(`weights/${record.id}/restore`).catch(() => null);

                            if (restored) {
                                notify.success(restored.message ?? 'Catatan timbang dikembalikan.');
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
