import { api } from '../../../lib/api';
import { readJson, showFlash, toneClass } from './shared';

/**
 * Animal detail shell (data-page="dashboard/animals/show").
 *
 * Alpine.store('animal'): { id, data, loading, error, reload(), set(data) } — data is the admin
 * AnimalResource from GET /api/v1/animals/{id}. Tab modules in ./tabs/*.js are loaded here and
 * receive ctx = { animalId, store, reload, api, config }.
 */
const tabModules = import.meta.glob('./tabs/*.js');

export default async function init(Alpine) {
    const config = readJson('animal-show-config', {});
    const animalId = config.animalId;

    Alpine.store('animal', {
        id: animalId,
        data: null,
        loading: true,
        error: null,

        async reload() {
            this.error = null;

            try {
                const response = await api.get(`animals/${animalId}`, null, { silent: true });
                this.set(response.data);
            } catch (error) {
                if (error.status === 404) {
                    window.location.assign(config.listUrl);

                    return;
                }

                this.error = error.isNetwork || error.isTimeout ? 'Koneksi bermasalah. Periksa sinyal lalu coba lagi.' : 'Terjadi gangguan saat memuat data.';
            } finally {
                this.loading = false;
            }
        },

        set(data) {
            this.data = data;
            window.dispatchEvent(new CustomEvent('animal-updated', { detail: data }));
        },
    });

    const store = Alpine.store('animal');
    const ctx = { animalId, store, reload: () => store.reload(), api, config };

    await Promise.all(
        Object.entries(tabModules).map(async ([path, loader]) => {
            try {
                const module = await loader();
                await module.default?.(Alpine, ctx);
            } catch (error) {
                console.error(`[animals/show] Tab ${path} gagal dimuat`, error);
            }
        }),
    );

    Alpine.data('animalShow', () => ({
        get animal() {
            return Alpine.store('animal').data;
        },
        toneClass,
        init() {
            showFlash(Alpine, api);
        },
    }));

    store.reload();
}
