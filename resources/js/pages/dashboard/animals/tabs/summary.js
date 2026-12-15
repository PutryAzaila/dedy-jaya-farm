import { formatDateLong, rupiah } from '../../../../lib/format';
import { notify } from '../../../../lib/notify';
import { setFlash } from '../shared';

/**
 * "Ringkasan" tab: facts, website/qurban toggles, archive / unarchive, move to trash.
 */
export default function init(Alpine, ctx) {
    const { api, config, store } = ctx;
    const path = `animals/${ctx.animalId}`;

    Alpine.data('animalSummaryTab', () => ({
        busy: null,
        archive: { reason: '', note: '' },
        archiveErrors: {},

        get animal() {
            return store.data;
        },

        get facts() {
            const animal = this.animal;

            if (!animal) {
                return [];
            }

            const details = animal.details ?? {};
            const rows = [
                { label: 'Jenis kelamin', value: animal.gender.label },
                { label: 'Tanggal lahir', value: animal.birth_date ? `${formatDateLong(animal.birth_date)}${animal.birth_date_is_estimate ? ' (perkiraan)' : ''}` : 'Tidak diketahui' },
                { label: 'Masuk kandang', value: animal.arrived_at ? formatDateLong(animal.arrived_at) : '–' },
                { label: 'Harga', value: animal.price_range_label },
                { label: 'Warna bulu', value: animal.coat_color ?? '–' },
                { label: 'Timbang terakhir', value: animal.last_weighed_at ? formatDateLong(animal.last_weighed_at) : 'Belum ditimbang' },
            ];

            if (animal.species.value === 'cow') {
                const score = details.body_condition_score;
                const labels = { 1: 'Kurus sekali', 2: 'Kurus', 3: 'Sedang', 4: 'Gemuk', 5: 'Gemuk sekali' };

                rows.push({ label: 'Kondisi badan', value: score ? `${labels[score]} (${score}/5)` : 'Belum dinilai' });
                rows.push({ label: 'Tali hidung', value: details.is_nose_roped ? 'Sudah pakai tali hidung' : 'Belum' });
            } else {
                rows.push({ label: 'Bentuk telinga', value: details.ear_type?.label ?? 'Belum dicatat' });

                if (animal.gender.value === 'betina') {
                    rows.push({ label: 'Menyusui', value: details.is_lactating ? 'Ya' : 'Tidak' });
                }
            }

            return rows;
        },

        /** Things the farmer should act on, shown in a box on top (only for animals still on the farm). */
        get attention() {
            const animal = this.animal;
            const items = [];

            if (!animal || !['available', 'booked'].includes(animal.status.value)) {
                return items;
            }

            if (!animal.last_weighed_at) {
                items.push({ text: 'Belum pernah ditimbang.', action: 'Timbang sekarang', href: `/dashboard/catat/timbang?ternak=${animal.id}` });
            } else {
                const days = Math.floor((Date.now() - new Date(`${animal.last_weighed_at}T00:00:00`).getTime()) / 86400000);

                if (days > 30) {
                    items.push({ text: `Sudah ${days} hari belum ditimbang.`, action: 'Timbang sekarang', href: `/dashboard/catat/timbang?ternak=${animal.id}` });
                }
            }

            // Only for users who may upload: the photo tab is read-only for everyone else.
            if (!animal.cover_photo && config.canManagePhotos) {
                items.push({ text: 'Belum ada foto. Pembeli lebih tertarik pada ternak yang ada fotonya.', action: 'Tambah foto', href: '#foto' });
            }

            return items;
        },

        get qurbanMode() {
            const override = this.animal?.qurban_override;

            return override === null || override === undefined ? 'auto' : override ? 'yes' : 'no';
        },

        get archiveReasonLabel() {
            return config.archiveReasons?.[this.archive.reason] ?? '';
        },

        async togglePublish() {
            const animal = this.animal;
            const next = !animal.is_published;
            const ok = await Alpine.store('confirm').ask({
                title: next ? 'Tampilkan di website?' : 'Sembunyikan dari website?',
                message: next
                    ? `${animal.display_name} akan terlihat oleh pembeli di katalog website.`
                    : `${animal.display_name} tidak akan terlihat oleh pembeli. Data tetap tersimpan.`,
                confirmText: next ? 'Ya, tampilkan' : 'Ya, sembunyikan',
            });

            if (!ok) {
                return;
            }

            await this.run('publish', () => api.patch(`${path}/publish`, { is_published: next }));
        },

        async setQurban(mode) {
            if (mode === this.qurbanMode) {
                return;
            }

            await this.run('qurban', () => api.patch(`${path}/qurban`, { qurban_override: { auto: null, yes: true, no: false }[mode] }));
        },

        openArchive() {
            this.archive = { reason: '', note: '' };
            this.archiveErrors = {};
            this.$dispatch('open-modal', 'arsipkan-ternak');
        },

        async submitArchive() {
            this.archiveErrors = {};

            if (!this.archive.reason) {
                this.archiveErrors.reason = 'Pilih alasan arsip.';

                return;
            }

            if (this.archive.reason === 'lainnya' && !this.archive.note.trim()) {
                this.archiveErrors.note = 'Tulis keterangan singkat untuk alasan "Lainnya".';

                return;
            }

            const animal = this.animal;
            const details = [
                { label: 'Ternak', value: `${animal.display_name} (${animal.tag_number})` },
                { label: 'Alasan', value: this.archiveReasonLabel },
            ];

            if (animal.status.value === 'booked') {
                details.push({ label: 'Booking', value: 'Akan dibatalkan otomatis' });
            }

            if (animal.qr_tag) {
                details.push({ label: 'QR', value: `${animal.qr_tag.code} dilepas dan bisa dipakai lagi` });
            }

            const ok = await Alpine.store('confirm').ask({
                title: 'Arsipkan ternak ini?',
                message: 'Ternak tidak lagi tampil di daftar aktif dan website. Riwayatnya tetap tersimpan dan bisa dikembalikan.',
                confirmText: 'Ya, arsipkan',
                tone: 'danger',
                details,
            });

            if (!ok) {
                return;
            }

            const done = await this.run('archive', () => api.post(`${path}/archive`, { reason: this.archive.reason, note: this.archive.note.trim() || null }), (error) => {
                this.archiveErrors = error.fieldErrors ?? {};
            });

            if (done) {
                this.$dispatch('close-modal', 'arsipkan-ternak');
            }
        },

        async unarchive() {
            const animal = this.animal;
            const ok = await Alpine.store('confirm').ask({
                title: 'Kembalikan dari arsip?',
                message: `${animal.display_name} akan kembali ke daftar ternak dengan status Tersedia.`,
                confirmText: 'Ya, kembalikan',
            });

            if (ok) {
                await this.run('unarchive', () => api.post(`${path}/unarchive`));
            }
        },

        async moveToTrash() {
            const animal = this.animal;
            const ok = await Alpine.store('confirm').ask({
                title: 'Pindahkan ke Sampah?',
                message: 'Gunakan ini hanya jika ternak salah dimasukkan. Untuk ternak mati atau dipotong, pilih "Arsipkan".',
                confirmText: 'Ya, pindahkan ke Sampah',
                tone: 'danger',
                details: [
                    { label: 'Ternak', value: `${animal.display_name} (${animal.tag_number})` },
                    ...(animal.qr_tag ? [{ label: 'QR', value: `${animal.qr_tag.code} akan dilepas` }] : []),
                ],
            });

            if (!ok) {
                return;
            }

            this.busy = 'delete';

            try {
                const response = await api.delete(path);
                setFlash(response.message, { undoRestoreId: animal.id, tone: 'info' });
                window.location.assign(config.listUrl);
            } catch (error) {
                this.busy = null;

                if (error.isValidation) {
                    notify.error(error.message);
                }
            }
        },

        /** Run an API action that returns the updated animal; shows the success message as a toast. */
        async run(name, action, onValidation = null) {
            if (this.busy) {
                return false;
            }

            this.busy = name;

            try {
                const response = await action();

                if (response?.data) {
                    store.set(response.data);
                }

                notify.success(response?.message ?? 'Tersimpan.');

                return true;
            } catch (error) {
                if (error.isValidation) {
                    onValidation?.(error);
                    notify.error(error.message);
                }

                return false;
            } finally {
                this.busy = null;
            }
        },

        rupiah,
    }));
}
