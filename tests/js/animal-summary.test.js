import { describe, it } from 'node:test';
import assert from 'node:assert/strict';
import { registerHooks } from 'node:module';

/**
 * QA (revision 3 follow-up): a worker saw "Belum ada foto … Tambah foto" on the Ringkasan tab, which opens the photo
 * tab where they cannot upload. Only users who may manage photos get that action.
 */

registerHooks({
    resolve(specifier, context, nextResolve) {
        try {
            return nextResolve(specifier, context);
        } catch (error) {
            if (specifier.startsWith('.') && !/\.\w+$/.test(specifier)) {
                return nextResolve(`${specifier}.js`, context);
            }

            throw error;
        }
    },
});

async function summaryTab(config) {
    const components = {};
    const fakeAlpine = { data: (name, factory) => (components[name] = factory), magic() {}, directive() {}, store() {}, bind() {} };
    const store = { data: { id: 7, status: { value: 'available' }, last_weighed_at: '2099-01-01', cover_photo: null } };
    (await import(new URL('../../resources/js/pages/dashboard/animals/tabs/summary.js', import.meta.url).href)).default(fakeAlpine, { api: {}, config, store, animalId: 7 });

    return components.animalSummaryTab();
}

describe('Ringkasan attention box', () => {
    it('offers "Tambah foto" to users who may manage photos', async () => {
        const tab = await summaryTab({ canManagePhotos: true });

        assert.ok(tab.attention.some((item) => item.action === 'Tambah foto'));
    });

    it('does not offer "Tambah foto" to a worker without the photo permission', async () => {
        const tab = await summaryTab({ canManagePhotos: false });

        assert.equal(tab.attention.some((item) => item.action === 'Tambah foto'), false);
    });
});
