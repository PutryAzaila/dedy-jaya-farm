import { api } from '../../../../lib/api';
import { notify } from '../../../../lib/notify';
import { timeAgo } from '../../../../lib/format';
import { animalLabel, errorMessage, printLink, scanText } from '../../qr/shared';

/**
 * Animal detail → "QR" tab (QR module). Loaded by pages/dashboard/animals/show.js.
 * Markup: resources/views/pages/dashboard/animals/tabs/qr.blade.php → x-data="animalQrTab({...})".
 * API: GET/POST/DELETE animals/{id}/qr-tag, GET qr-tags?status=kosong, POST qr-tags/{id}/assign.
 */
export default function init(Alpine) {
    if (Alpine.__qrTabRegistered) {
        return;
    }

    Alpine.__qrTabRegistered = true;

    Alpine.data('animalQrTab', ({ animalId, printUrl, qrPageUrl } = {}) => ({
        animalId,
        printUrl,
        qrPageUrl,
        data: null,
        loading: true,
        error: null,
        busy: false,
        freeTags: { open: false, loading: false, error: false, items: [] },

        init() {
            this.load();
        },

        async load() {
            this.loading = true;
            this.error = null;

            try {
                this.data = (await api.get(`animals/${this.animalId}/qr-tag`, null, { silent: true })).data;
            } catch (error) {
                this.error = error.isNetwork || error.isTimeout ? 'Koneksi bermasalah. Periksa sinyal lalu coba lagi.' : 'Data QR gagal dimuat.';
            }

            this.loading = false;
        },

        printLink(ids) {
            return printLink(this.printUrl, ids);
        },

        scanSummary() {
            const scans = this.data?.scans;

            if (!scans?.total) {
                return 'Belum pernah dipindai pembeli';
            }

            const last = scans.last_scanned_at ? ` · terakhir ${timeAgo(scans.last_scanned_at)}` : '';

            return scanText(scans.total, scans.last_30_days) + last;
        },

        async createAndAttach() {
            const confirmed = await Alpine.store('confirm').ask({
                title: 'Buat & pasang QR?',
                message: 'QR baru dibuat dan langsung dipasang ke ternak ini. Setelah itu tinggal cetak labelnya.',
                confirmText: 'Ya, buat QR',
                details: [
                    { label: 'Ternak', value: animalLabel(this.data.animal) },
                    { label: 'Kode QR baru', value: this.data.next_code },
                ],
            });

            if (!confirmed) {
                return;
            }

            this.busy = true;

            try {
                const response = await api.post(`animals/${this.animalId}/qr-tag`, {}, { silent: true });
                this.data = response.data;
                this.freeTags.open = false;
                notify.success(response.message, {
                    action: { label: 'Cetak label', handler: () => window.location.assign(this.printLink([response.data.tag.id])) },
                });
            } catch (error) {
                notify.error(errorMessage(error));
            }

            this.busy = false;
        },

        toggleFreeTags() {
            this.freeTags.open = !this.freeTags.open;

            if (this.freeTags.open) {
                this.loadFreeTags();
            }
        },

        async loadFreeTags() {
            this.freeTags.loading = true;
            this.freeTags.error = false;

            try {
                this.freeTags.items = (await api.get('qr-tags', { status: 'kosong', per_page: 50 }, { silent: true })).data ?? [];
            } catch {
                this.freeTags.error = true;
            }

            this.freeTags.loading = false;
        },

        async attachExisting(tag) {
            const confirmed = await Alpine.store('confirm').ask({
                title: `Pasang QR ${tag.code}?`,
                message: 'Pastikan label yang ditempel di kandang memang bertuliskan kode ini.',
                confirmText: 'Ya, pasang',
                details: [
                    { label: 'QR', value: tag.code },
                    { label: 'Ternak', value: animalLabel(this.data.animal) },
                ],
            });

            if (!confirmed) {
                return;
            }

            this.busy = true;

            try {
                const response = await api.post(`qr-tags/${tag.id}/assign`, { animal_id: this.animalId }, { silent: true });
                notify.success(response.message);
                this.freeTags.open = false;
                await this.load();
            } catch (error) {
                notify.error(errorMessage(error));
            }

            this.busy = false;
        },

        async release() {
            const tag = this.data.tag;
            const confirmed = await Alpine.store('confirm').ask({
                title: `Lepas QR ${tag.code}?`,
                message: 'Pembeli yang memindai label ini tidak akan lagi melihat ternak ini. Labelnya bisa dipakai untuk ternak lain.',
                confirmText: 'Ya, lepas QR',
                tone: 'danger',
                details: [{ label: 'Ternak', value: animalLabel(this.data.animal) }],
            });

            if (!confirmed) {
                return;
            }

            this.busy = true;

            try {
                const response = await api.delete(`animals/${this.animalId}/qr-tag`, { silent: true });
                this.data = response.data;
                notify.success(response.message);
            } catch (error) {
                notify.error(errorMessage(error));
            }

            this.busy = false;
        },
    }));
}
