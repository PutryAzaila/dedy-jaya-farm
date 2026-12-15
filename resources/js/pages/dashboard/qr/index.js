import { api } from '../../../lib/api';
import { runBulkAction } from '../../../lib/bulk';
import { notify } from '../../../lib/notify';
import { BULK_LIMIT } from '../../../lib/selection';
import { copyText } from '../../../components/shared';
import { animalLabel, errorMessage, printLink, scanText } from './shared';

/**
 * /dashboard/qr — list, stats, create (for an animal or blank in bulk), attach / move / release, print selection.
 * API: GET qr-tags, qr-tags/stats, qr-tags/animal-options; POST qr-tags/bulk, qr-tags/{id}/assign,
 * qr-tags/{id}/release, animals/{id}/qr-tag; DELETE qr-tags/{id}.
 */
export default function init(Alpine) {
    Alpine.data('qrPage', ({ printUrl, openCreate = false, status = 'semua' } = {}) => ({
        printUrl,
        status,
        q: '',
        stats: null,
        statsError: false,
        items: [],
        total: null,
        nextUrl: null,
        loading: true,
        loadingMore: false,
        error: null,
        selected: [],
        busy: false,
        createMode: 'animal',
        bulkCount: 8,
        assignTag: null,
        actionTag: null,
        pickerPurpose: 'create',
        picker: { q: '', items: [], loading: false, error: false, withoutTagOnly: true },
        filterOptions: [
            { value: 'semua', label: 'Semua' },
            { value: 'terpasang', label: 'Terpasang' },
            { value: 'kosong', label: 'Kosong' },
        ],
        listFetcher: api.latest(),
        pickerFetcher: api.latest(),

        init() {
            this.loadStats();
            this.reload();

            if (openCreate) {
                this.$nextTick(() => this.openCreateSheet());
            }
        },

        countFor(value) {
            if (!this.stats) {
                return null;
            }

            return { semua: this.stats.total, terpasang: this.stats.assigned, kosong: this.stats.unassigned }[value] ?? null;
        },

        async loadStats() {
            this.statsError = false;

            try {
                this.stats = (await api.get('qr-tags/stats', null, { silent: true })).data;
            } catch {
                this.statsError = true;
            }
        },

        setStatus(value) {
            if (this.status === value) {
                return;
            }

            this.status = value;
            const url = new URL(window.location.href);
            value === 'semua' ? url.searchParams.delete('status') : url.searchParams.set('status', value);
            url.searchParams.delete('aksi');
            history.replaceState(history.state, '', url);
            this.reload();
        },

        async reload() {
            this.loading = true;
            this.error = null;

            try {
                const response = await this.listFetcher('qr-tags', { status: this.status, q: this.q || undefined }, { silent: true });
                this.items = response.data ?? [];
                this.total = response.meta?.total ?? this.items.length;
                this.nextUrl = response.links?.next ?? null;
            } catch (error) {
                if (error.isAbort) {
                    return;
                }

                this.error = error.isNetwork || error.isTimeout ? 'Koneksi bermasalah. Periksa sinyal lalu coba lagi.' : 'Data QR gagal dimuat.';
            }

            this.loading = false;
        },

        async more() {
            if (!this.nextUrl || this.loadingMore) {
                return;
            }

            this.loadingMore = true;

            try {
                const response = await api.get(this.nextUrl, null, { silent: true });
                this.items = [...this.items, ...(response.data ?? [])];
                this.nextUrl = response.links?.next ?? null;
            } catch {
                notify.error('Gagal memuat QR berikutnya. Coba lagi.');
            }

            this.loadingMore = false;
        },

        refreshAll() {
            this.loadStats();
            this.reload();
        },

        scanText(tag) {
            return scanText(tag.scans_count, tag.scans_last_30_days);
        },

        /** Empty (unattached) tags currently on screen, candidates for "Pilih semua QR kosong". */
        get freeVisible() {
            return this.items.filter((tag) => !tag.animal).length;
        },

        selectAllFree() {
            const ids = this.items.filter((tag) => !tag.animal).map((tag) => tag.id);
            this.selected = [...new Set([...this.selected, ...ids])];
        },

        isSelected(id) {
            return this.selected.includes(id);
        },

        toggleSelected(id) {
            this.selected = this.isSelected(id) ? this.selected.filter((item) => item !== id) : [...this.selected, id];
        },

        printLink(ids = []) {
            return printLink(this.printUrl, ids);
        },

        /** "Q001, Q002, Q003 +4 lainnya" for the confirmation dialogs. */
        selectedCodes() {
            const codes = this.items.filter((tag) => this.selected.includes(tag.id)).map((tag) => tag.code);
            const shown = codes.slice(0, 3);
            const rest = this.selected.length - shown.length;

            return shown.join(', ') + (rest > 0 ? ` +${rest} lainnya` : '');
        },

        async bulkPrint() {
            const ids = [...this.selected];
            const confirmed = await Alpine.store('confirm').ask({
                title: `Cetak ${ids.length} label QR?`,
                message: 'Halaman cetak dibuka dengan label yang dipilih. Pakai kertas A4 dan skala 100%.',
                confirmText: 'Buka halaman cetak',
                details: [{ label: 'Jumlah dipilih', value: String(ids.length) }, { label: 'QR', value: this.selectedCodes() }],
            });

            if (confirmed) {
                window.location.assign(this.printLink(ids));
            }
        },

        async bulkDelete() {
            if (this.selected.length > BULK_LIMIT) {
                notify.warn(`Paling banyak ${BULK_LIMIT} QR sekaligus. Kurangi pilihannya.`);

                return;
            }

            const data = await runBulkAction(Alpine, {
                url: 'qr-tags/bulk-delete',
                ids: [...this.selected],
                title: `Hapus ${this.selected.length} QR?`,
                message: 'Hanya QR yang belum pernah dipasang dan belum pernah dipindai yang dihapus. QR lain dilewati dan tetap bisa dipakai ulang.',
                confirmText: 'Ya, hapus',
                tone: 'danger',
                details: [{ label: 'QR', value: this.selectedCodes() }],
            });

            if (data) {
                const deleted = new Set(data.processed.map((item) => item.id));
                this.selected = this.selected.filter((id) => !deleted.has(id));
                this.refreshAll();
            }
        },

        bulkPreview() {
            const next = this.stats?.next_code;
            const count = Math.min(50, Math.max(1, Number(this.bulkCount) || 1));

            if (!next) {
                return `${count} label baru dengan kode berurutan.`;
            }

            const match = next.match(/^(\D*)(\d+)$/);

            if (!match || count <= 1) {
                return `Kode yang dibuat: ${next}`;
            }

            const last = String(Number(match[2]) + count - 1).padStart(match[2].length, '0');

            return `Kode yang dibuat: ${next} sampai ${match[1]}${last}`;
        },

        openSheet(name) {
            window.dispatchEvent(new CustomEvent('open-modal', { detail: name }));
        },

        closeSheet(name) {
            window.dispatchEvent(new CustomEvent('close-modal', { detail: name }));
        },

        openCreateSheet(mode = 'animal', withoutTagOnly = true) {
            // Creating for an animal also attaches the tag (dashboard:qr:assign); without it only blank tags.
            this.createMode = mode === 'animal' && !this.$store.auth.can('dashboard:qr:assign') ? 'blank' : mode;
            mode = this.createMode;
            this.pickerPurpose = 'create';
            this.picker.withoutTagOnly = withoutTagOnly;
            this.picker.q = '';
            this.openSheet('qr-buat');

            if (mode === 'animal') {
                this.searchAnimals();
            }
        },

        openAssignSheet(tag) {
            this.closeSheet('qr-aksi');
            this.assignTag = tag;
            this.pickerPurpose = 'assign';
            this.picker.q = '';
            this.picker.withoutTagOnly = true;
            this.openSheet('qr-pasang');
            this.searchAnimals();
        },

        openActions(tag) {
            this.actionTag = tag;
            this.openSheet('qr-aksi');
        },

        async searchAnimals() {
            this.picker.loading = true;
            this.picker.error = false;

            try {
                const response = await this.pickerFetcher(
                    'qr-tags/animal-options',
                    { q: this.picker.q || undefined, without_tag: this.picker.withoutTagOnly ? 1 : undefined },
                    { silent: true },
                );
                this.picker.items = (response.data ?? []).filter((animal) => !this.assignTag || animal.id !== this.assignTag.animal?.id || this.pickerPurpose !== 'assign');
            } catch (error) {
                if (error.isAbort) {
                    return;
                }

                this.picker.error = true;
            }

            this.picker.loading = false;
        },

        pickAnimal(animal) {
            return this.pickerPurpose === 'assign' ? this.assignTo(this.assignTag, animal) : this.createForAnimal(animal);
        },

        async createForAnimal(animal) {
            const details = [
                { label: 'Ternak', value: animalLabel(animal) },
                { label: 'Kode QR baru', value: this.stats?.next_code ?? 'otomatis' },
            ];

            if (animal.qr_code) {
                notify.warn(`${animal.display_name} sudah punya QR ${animal.qr_code}. Pilih "Pindahkan" dari kartu QR jika ingin mengganti.`);

                return;
            }

            const confirmed = await Alpine.store('confirm').ask({
                title: 'Buat & pasang QR?',
                message: 'QR baru dibuat dan langsung dipasang ke ternak ini. Setelah itu tinggal cetak labelnya.',
                confirmText: 'Ya, buat QR',
                details,
            });

            if (!confirmed) {
                return;
            }

            this.busy = true;

            try {
                const response = await api.post(`animals/${animal.id}/qr-tag`, {}, { silent: true });
                const tag = response.data.tag;
                this.closeSheet('qr-buat');
                Alpine.store('toast').success(response.message, {
                    action: { label: 'Cetak label', handler: () => window.location.assign(this.printLink([tag.id])) },
                });
                this.refreshAll();
            } catch (error) {
                notify.error(errorMessage(error));
            }

            this.busy = false;
        },

        /** Bulk action: ask first (G2), the codes are taken from the sequence and cannot be reused once printed. */
        async createBlank() {
            if (this.busy) {
                return;
            }

            const count = Math.min(50, Math.max(1, Number(this.bulkCount) || 1));
            const confirmed = await Alpine.store('confirm').ask({
                title: `Buat ${count} QR kosong?`,
                message: 'Label dibuat dengan kode berurutan dan belum dipasang ke ternak. Setelah itu tinggal cetak, lalu pasang ke ternak kapan saja.',
                confirmText: `Ya, buat ${count} QR`,
                details: [
                    { label: 'Jumlah', value: `${count} label` },
                    { label: 'Kode', value: this.bulkPreview().replace(/^Kode yang dibuat: /, '') },
                ],
            });

            if (!confirmed) {
                return;
            }

            this.busy = true;

            try {
                const response = await api.post('qr-tags/bulk', { count }, { silent: true });
                const ids = (response.data ?? []).map((tag) => tag.id);
                this.closeSheet('qr-buat');
                Alpine.store('toast').success(response.message, {
                    action: { label: 'Cetak sekarang', handler: () => window.location.assign(this.printLink(ids)) },
                });
                this.selected = ids;
                this.refreshAll();
            } catch (error) {
                notify.error(errorMessage(error));
            }

            this.busy = false;
        },

        async assignTo(tag, animal, move = false) {
            if (!tag) {
                return;
            }

            if (!move) {
                const details = [
                    { label: 'QR', value: tag.code },
                    { label: 'Ternak', value: animalLabel(animal) },
                ];

                if (tag.animal) {
                    details.push({ label: 'Dilepas dari', value: animalLabel(tag.animal) });
                }

                if (animal.qr_code) {
                    details.push({ label: 'QR lama ternak ini', value: `${animal.qr_code} (akan dilepas)` });
                }

                const confirmed = await Alpine.store('confirm').ask({
                    title: tag.animal ? 'Pindahkan QR?' : 'Pasang QR?',
                    message: 'Setelah ini, pembeli yang memindai QR ini akan melihat data ternak yang dipilih.',
                    confirmText: tag.animal ? 'Ya, pindahkan' : 'Ya, pasang',
                    details,
                });

                if (!confirmed) {
                    return;
                }

                move = Boolean(tag.animal);
            }

            this.busy = true;

            try {
                const response = await api.post(`qr-tags/${tag.id}/assign`, { animal_id: animal.id, move }, { silent: true });
                this.closeSheet('qr-pasang');
                notify.success(response.message);
                this.refreshAll();
            } catch (error) {
                const moveQuestion = error?.data?.errors?.move?.[0];

                if (error.status === 422 && moveQuestion && !move) {
                    this.busy = false;

                    if (await Alpine.store('confirm').ask({ title: 'QR masih terpasang', message: moveQuestion, confirmText: 'Ya, pindahkan' })) {
                        return this.assignTo(tag, animal, true);
                    }

                    return;
                }

                notify.error(errorMessage(error));
            }

            this.busy = false;
        },

        async release(tag) {
            this.closeSheet('qr-aksi');

            const confirmed = await Alpine.store('confirm').ask({
                title: `Lepas QR ${tag.code}?`,
                message: 'QR tidak lagi menunjuk ke ternak ini. Labelnya bisa dipakai lagi untuk ternak lain.',
                confirmText: 'Ya, lepas QR',
                tone: 'danger',
                details: [{ label: 'Ternak', value: animalLabel(tag.animal) }],
            });

            if (!confirmed) {
                return;
            }

            try {
                const response = await api.post(`qr-tags/${tag.id}/release`, {}, { silent: true });
                notify.success(response.message);
                this.refreshAll();
            } catch (error) {
                notify.error(errorMessage(error));
            }
        },

        async remove(tag) {
            this.closeSheet('qr-aksi');

            const confirmed = await Alpine.store('confirm').ask({
                title: `Hapus QR ${tag.code}?`,
                message: 'Hanya untuk QR yang belum pernah dicetak atau dipasang. Kalau labelnya sudah dicetak, lebih baik disimpan untuk ternak berikutnya.',
                confirmText: 'Ya, hapus',
                tone: 'danger',
            });

            if (!confirmed) {
                return;
            }

            try {
                const response = await api.delete(`qr-tags/${tag.id}`, { silent: true });
                notify.success(response.message);
                this.selected = this.selected.filter((id) => id !== tag.id);
                this.refreshAll();
            } catch (error) {
                notify.error(errorMessage(error));
            }
        },

        copyLink(tag) {
            if (tag) {
                copyText(tag.url, `Alamat QR ${tag.code} disalin`);
            }
        },
    }));
}
