import { api, latest } from '../../../../lib/api';
import { notify } from '../../../../lib/notify';
import { loadErrorMessage, prefersReducedMotion } from './compose';

/**
 * "/q/Q001" URL, "Q001" or anything typed → upper-case QR code / search term.
 */
export function extractQrCode(text) {
    const raw = String(text ?? '').trim();
    const match = raw.match(/\/q\/([A-Za-z0-9_-]+)/i);

    return (match ? match[1] : raw).toUpperCase();
}

/**
 * Animal picker part for the quick record pages: search by tag / name / QR code,
 * species chips, camera QR scan (BarcodeDetector when the phone supports it), "Muat lagi".
 * The host component may implement onAnimalPicked(animal) / onAnimalCleared().
 */
export function pickerPart({ preselectId = null } = {}) {
    const fetcher = latest();
    let debounce = null;
    let requestId = 0;
    let stream = null;
    let loop = null;

    return {
        picker: {
            q: '',
            species: '',
            items: [],
            loading: true,
            loadingMore: false,
            error: null,
            next: null,
            total: null,
            scanSupported: typeof window !== 'undefined' && 'BarcodeDetector' in window && Boolean(navigator.mediaDevices?.getUserMedia),
            scanning: false,
            scanError: null,
        },
        selected: null,

        async pickerInit() {
            if (preselectId) {
                try {
                    const response = await api.get(`records/animals/${preselectId}`, null, { silent: true });
                    this.pickAnimal(response.data, { scroll: false });
                } catch {
                    notify.warn('Ternak yang dipilih tidak ditemukan. Silakan pilih dari daftar.');
                }
            }

            await this.pickerLoad();
        },

        pickerInput() {
            clearTimeout(debounce);
            debounce = setTimeout(() => this.pickerLoad(), 300);
        },

        pickerSetSpecies(species) {
            this.picker.species = species;
            this.pickerLoad();
        },

        pickerClearSearch() {
            this.picker.q = '';
            this.pickerLoad();
        },

        async pickerLoad({ autoSelect = false } = {}) {
            const current = ++requestId;
            this.picker.loading = true;
            this.picker.error = null;

            try {
                const response = await fetcher('records/animals', { q: this.picker.q.trim(), species: this.picker.species }, { silent: true });
                this.picker.items = response?.data ?? [];
                this.picker.next = response?.links?.next ?? null;
                this.picker.total = response?.meta?.total ?? this.picker.items.length;

                if (autoSelect) {
                    if (this.picker.items.length === 1) {
                        this.pickAnimal(this.picker.items[0]);
                    } else if (this.picker.items.length === 0 && /^Q\d+$/i.test(this.picker.q.trim())) {
                        notify.warn(`QR ${this.picker.q.trim().toUpperCase()} belum terpasang di ternak mana pun.`);
                    }
                }
            } catch (error) {
                if (error.isAbort) {
                    return;
                }

                this.picker.error = loadErrorMessage(error, 'Daftar ternak');
            } finally {
                if (current === requestId) {
                    this.picker.loading = false;
                }
            }
        },

        async pickerMore() {
            if (!this.picker.next || this.picker.loadingMore) {
                return;
            }

            this.picker.loadingMore = true;

            try {
                const response = await api.get(this.picker.next, null, { silent: true });
                this.picker.items = [...this.picker.items, ...(response?.data ?? [])];
                this.picker.next = response?.links?.next ?? null;
            } catch (error) {
                notify.error(loadErrorMessage(error, 'Daftar ternak'));
            } finally {
                this.picker.loadingMore = false;
            }
        },

        pickAnimal(animal, { scroll = true } = {}) {
            this.selected = animal;
            this.onAnimalPicked?.(animal);

            if (scroll) {
                window.scrollTo({ top: 0, behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
            }
        },

        changeAnimal() {
            this.selected = null;
            this.onAnimalCleared?.();
        },

        /** Replace a picker card (e.g. after weighing it shows the new weight). */
        pickerReplace(animal) {
            this.picker.items = this.picker.items.map((item) => (item.id === animal.id ? { ...item, ...animal } : item));
        },

        weighedLabel(animal) {
            if (!animal.last_weighed_at) {
                return 'Belum pernah ditimbang';
            }

            const days = animal.days_since_weighed;
            const when = days === 0 ? 'hari ini' : days === 1 ? 'kemarin' : `${days} hari lalu`;

            return `Terakhir ${when} · ${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(animal.current_weight_kg)} kg`;
        },

        weighedTone(animal) {
            if (!animal.last_weighed_at || animal.days_since_weighed > 30) {
                return 'warn';
            }

            return 'neutral';
        },

        async startScan() {
            this.picker.scanError = null;
            this.$dispatch('open-modal', 'pindai-qr');
            this.picker.scanning = true;

            try {
                const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
                stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });

                // The sheet may have been closed while the phone was asking for camera permission.
                if (!this.picker.scanning) {
                    this.stopScan(false);

                    return;
                }

                await this.$nextTick();
                const video = document.getElementById('pindai-qr-video');
                video.srcObject = stream;
                await video.play();

                const tick = async () => {
                    if (!this.picker.scanning) {
                        return;
                    }

                    try {
                        const codes = await detector.detect(video);

                        if (codes.length > 0) {
                            this.onScanned(codes[0].rawValue);

                            return;
                        }
                    } catch {
                        // frame not ready yet — try again
                    }

                    loop = setTimeout(tick, 250);
                };

                tick();
            } catch (error) {
                this.picker.scanError =
                    error?.name === 'NotAllowedError'
                        ? 'Izin kamera ditolak. Izinkan kamera di pengaturan browser, atau ketik kode QR di kolom pencarian.'
                        : 'Kamera tidak bisa dibuka. Ketik kode QR (contoh Q001) di kolom pencarian.';
                this.stopScan(false);
            }
        },

        stopScan(close = true) {
            this.picker.scanning = false;
            clearTimeout(loop);
            stream?.getTracks().forEach((track) => track.stop());
            stream = null;

            if (close) {
                this.$dispatch('close-modal', 'pindai-qr');
            }
        },

        onScanned(text) {
            this.stopScan();
            navigator.vibrate?.(60);
            const code = extractQrCode(text);
            this.picker.q = code;
            notify.info(`QR ${code} terbaca. Mencari ternaknya…`);
            this.pickerLoad({ autoSelect: true });
        },
    };
}
