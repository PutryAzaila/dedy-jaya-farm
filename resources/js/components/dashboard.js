import { downscaleImage } from '../lib/image';
import { dashboardSearch } from './dashboard-search';
import { notify } from '../lib/notify';

/**
 * Dashboard-only Alpine components.
 */
export function registerDashboardComponents(Alpine) {
    Alpine.data('dashboardSearch', dashboardSearch);

    /**
     * Photo picker: preview, reorder (drag or ▲/▼ buttons), choose cover, client-side downscale.
     *
     * x-data="photoPicker({ max: 10, maxSize: 1920, existing: [{ id: 5, url: '…', is_cover: true }] })"
     * items: [{ key, id?, file?, url, isCover, processing }]
     * Methods: pick(event|FileList), remove(key), move(key, ±1), setCover(key), appendTo(formData, field='photos')
     */
    Alpine.data('photoPicker', ({ max = 10, maxSize = 1920, existing = [], maxFileMb = 15 } = {}) => ({
        items: existing.map((photo, index) => ({
            key: `existing-${photo.id}`,
            id: photo.id,
            file: null,
            url: photo.url ?? photo.thumb_url,
            isCover: Boolean(photo.is_cover ?? index === 0),
            processing: false,
        })),
        dragKey: null,
        processing: 0,
        removedIds: [],

        get canAdd() {
            return this.items.length < max;
        },
        get remaining() {
            return Math.max(0, max - this.items.length);
        },

        async pick(source) {
            const files = [...(source?.target?.files ?? source ?? [])].filter((file) => file.type.startsWith('image/') || /\.hei[cf]$/i.test(file.name));

            if (source?.target) {
                source.target.value = '';
            }

            const accepted = files.slice(0, this.remaining);

            if (files.length > accepted.length) {
                notify.warn(`Maksimal ${max} foto. ${files.length - accepted.length} foto tidak ditambahkan.`);
            }

            for (const original of accepted) {
                if (original.size > maxFileMb * 1024 * 1024) {
                    notify.warn(`Foto "${original.name}" terlalu besar (maks ${maxFileMb} MB).`);
                    continue;
                }

                const key = `new-${crypto.randomUUID?.() ?? Math.random().toString(36).slice(2)}`;
                const item = { key, id: null, file: original, url: URL.createObjectURL(original), isCover: false, processing: true };
                this.items.push(item);
                this.processing++;

                downscaleImage(original, { maxSize })
                    .then((file) => {
                        const target = this.items.find((entry) => entry.key === key);

                        if (target && file !== original) {
                            URL.revokeObjectURL(target.url);
                            target.file = file;
                            target.url = URL.createObjectURL(file);
                        }
                    })
                    .finally(() => {
                        const target = this.items.find((entry) => entry.key === key);

                        if (target) {
                            target.processing = false;
                        }

                        this.processing--;
                    });
            }

            this.ensureCover();
        },

        remove(key) {
            const item = this.items.find((entry) => entry.key === key);

            if (item?.file) {
                URL.revokeObjectURL(item.url);
            }

            if (item?.id) {
                this.removedIds.push(item.id);
            }

            this.items = this.items.filter((entry) => entry.key !== key);
            this.ensureCover();
        },

        move(key, direction) {
            const index = this.items.findIndex((entry) => entry.key === key);
            const target = index + direction;

            if (index < 0 || target < 0 || target >= this.items.length) {
                return;
            }

            const next = [...this.items];
            [next[index], next[target]] = [next[target], next[index]];
            this.items = next;
        },

        setCover(key) {
            this.items.forEach((entry) => (entry.isCover = entry.key === key));
        },

        ensureCover() {
            if (this.items.length && !this.items.some((entry) => entry.isCover)) {
                this.items[0].isCover = true;
            }
        },

        dragStart(key) {
            this.dragKey = key;
        },
        dragOver(key) {
            if (!this.dragKey || this.dragKey === key) {
                return;
            }

            const from = this.items.findIndex((entry) => entry.key === this.dragKey);
            const to = this.items.findIndex((entry) => entry.key === key);
            const next = [...this.items];
            const [moved] = next.splice(from, 1);
            next.splice(to, 0, moved);
            this.items = next;
        },
        dragEnd() {
            this.dragKey = null;
        },

        /** Appends new files as field[], order as order[] (existing ids or "new:<index>"), cover and removed ids. */
        appendTo(formData, field = 'photos') {
            let newIndex = 0;

            this.items.forEach((entry) => {
                if (entry.file) {
                    formData.append(`${field}[]`, entry.file);
                    formData.append('order[]', `new:${newIndex}`);

                    if (entry.isCover) {
                        formData.append('cover', `new:${newIndex}`);
                    }

                    newIndex++;
                } else {
                    formData.append('order[]', String(entry.id));

                    if (entry.isCover) {
                        formData.append('cover', String(entry.id));
                    }
                }
            });

            this.removedIds.forEach((id) => formData.append('removed[]', String(id)));

            return formData;
        },

        destroy() {
            this.items.forEach((entry) => entry.file && URL.revokeObjectURL(entry.url));
        },
    }));

    /**
     * "Pasang di layar HP" helper. x-data="pwaInstall" → canInstall, isIos, isStandalone, install(), dismiss()
     */
    Alpine.data('pwaInstall', () => ({
        canInstall: Boolean(window.__deferredInstallPrompt),
        isStandalone: window.matchMedia?.('(display-mode: standalone)').matches || window.navigator.standalone === true,
        isIos: /iphone|ipad|ipod/i.test(window.navigator.userAgent),
        dismissed: Alpine.$persist(false).as('dj-pwa-dismissed'),

        init() {
            window.addEventListener('pwa-installable', () => (this.canInstall = true));
            window.addEventListener('appinstalled', () => {
                this.canInstall = false;
                this.isStandalone = true;
                notify.success('Aplikasi berhasil dipasang di layar HP.');
            });
        },

        get visible() {
            return !this.dismissed && !this.isStandalone && (this.canInstall || this.isIos);
        },

        async install() {
            const prompt = window.__deferredInstallPrompt;

            if (!prompt) {
                return;
            }

            prompt.prompt();
            await prompt.userChoice.catch(() => null);
            window.__deferredInstallPrompt = null;
            this.canInstall = false;
        },

        dismiss() {
            this.dismissed = true;
        },
    }));
}

/** Capture beforeinstallprompt early and register the dashboard service worker. */
export function setupPwa() {
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        window.__deferredInstallPrompt = event;
        window.dispatchEvent(new CustomEvent('pwa-installable'));
    });

    if ('serviceWorker' in navigator && window.isSecureContext) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js', { scope: '/dashboard' }).catch(() => {});
        });
    }
}
