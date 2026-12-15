import { downscaleImage } from '../../../../lib/image';
import { notify } from '../../../../lib/notify';

const MAX_PHOTOS = 12;
const POLL_MS = 4000;
const POLL_LIMIT = 30;

/**
 * "Foto" tab: upload more photos (downscaled in the browser), reorder, choose cover, delete.
 * Newly uploaded photos are processed by a queue job; this tab polls until they are ready.
 */
export default function init(Alpine, ctx) {
    const { api, store } = ctx;
    const path = `animals/${ctx.animalId}/photos`;

    Alpine.data('animalPhotosTab', () => ({
        photos: [],
        loading: true,
        error: null,
        uploading: false,
        uploadLabel: '',
        busyId: null,
        pollTimer: null,
        polls: 0,
        pollGaveUp: false,

        init() {
            this.load();
        },

        destroy() {
            clearTimeout(this.pollTimer);
        },

        get remaining() {
            return Math.max(0, MAX_PHOTOS - this.photos.length);
        },
        get hasProcessing() {
            return this.photos.some((photo) => photo.is_processing);
        },

        /** "Periksa lagi" after automatic checking stopped. */
        checkAgain() {
            this.polls = 0;
            this.pollGaveUp = false;
            this.load({ silent: true });
        },

        async load({ silent = false } = {}) {
            if (!silent) {
                this.loading = true;
            }

            this.error = null;

            try {
                const response = await api.get(path, null, { silent: true });
                this.photos = response.data;
                this.schedulePoll();
            } catch (error) {
                this.error = error.isNetwork || error.isTimeout ? 'Koneksi bermasalah. Periksa sinyal lalu coba lagi.' : 'Foto gagal dimuat.';
            } finally {
                this.loading = false;
            }
        },

        schedulePoll() {
            clearTimeout(this.pollTimer);

            if (!this.hasProcessing) {
                if (this.polls > 0) {
                    store.reload();
                }

                this.polls = 0;

                return;
            }

            if (this.polls >= POLL_LIMIT) {
                this.pollGaveUp = true;

                return;
            }

            this.pollGaveUp = false;
            this.polls++;
            this.pollTimer = setTimeout(() => this.load({ silent: true }), POLL_MS);
        },

        async upload(event) {
            const files = [...(event.target.files ?? [])];
            event.target.value = '';

            if (!files.length) {
                return;
            }

            const accepted = files.slice(0, this.remaining);

            if (files.length > accepted.length) {
                notify.warn(`Maksimal ${MAX_PHOTOS} foto per ternak. ${files.length - accepted.length} foto tidak diunggah.`);
            }

            if (!accepted.length) {
                return;
            }

            this.uploading = true;
            this.uploadLabel = 'Menyiapkan foto…';

            try {
                const prepared = await Promise.all(accepted.map((file) => downscaleImage(file, { maxSize: 1920 })));
                const formData = new FormData();
                prepared.forEach((file) => formData.append('photos[]', file));
                this.uploadLabel = `Mengunggah ${prepared.length} foto…`;

                const response = await api.upload(path, formData);
                notify.success(`${response.message} Foto sedang diproses, tunggu sebentar.`);
                await this.load({ silent: true });
                store.reload();
            } catch (error) {
                if (error.isValidation) {
                    notify.error(Object.values(error.fieldErrors ?? {})[0] ?? error.message);
                } else if (error.status === 413) {
                    notify.error('Foto terlalu besar untuk dikirim. Coba pilih lebih sedikit foto sekaligus.');
                }
            } finally {
                this.uploading = false;
            }
        },

        async makeCover(photo) {
            if (photo.is_cover || this.busyId) {
                return;
            }

            this.busyId = photo.id;

            try {
                const response = await api.patch(`${path}/${photo.id}/cover`);
                this.photos = this.photos.map((item) => ({ ...item, is_cover: item.id === photo.id }));
                notify.success(response.message);
                store.reload();
            } finally {
                this.busyId = null;
            }
        },

        async move(photo, direction) {
            const index = this.photos.findIndex((item) => item.id === photo.id);
            const target = index + direction;

            if (index < 0 || target < 0 || target >= this.photos.length || this.busyId) {
                return;
            }

            const previous = [...this.photos];
            const next = [...this.photos];
            [next[index], next[target]] = [next[target], next[index]];
            this.photos = next;
            this.busyId = photo.id;

            try {
                await api.patch(`${path}/order`, { order: next.map((item) => item.id) }, { silent: true });
            } catch {
                this.photos = previous;
                notify.error('Urutan foto gagal disimpan. Coba lagi.');
            } finally {
                this.busyId = null;
            }
        },

        async remove(photo) {
            const ok = await Alpine.store('confirm').ask({
                title: 'Hapus foto ini?',
                message: photo.is_cover ? 'Ini foto sampul. Foto berikutnya akan otomatis menjadi sampul.' : 'Foto akan dihapus permanen.',
                confirmText: 'Ya, hapus foto',
                tone: 'danger',
            });

            if (!ok) {
                return;
            }

            this.busyId = photo.id;

            try {
                const response = await api.delete(`${path}/${photo.id}`);
                notify.success(response.message);
                await this.load({ silent: true });
                store.reload();
            } finally {
                this.busyId = null;
            }
        },
    }));
}
