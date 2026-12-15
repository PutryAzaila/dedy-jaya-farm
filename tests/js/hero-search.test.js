import { describe, it, beforeEach } from 'node:test';
import assert from 'node:assert/strict';
import { registerHooks } from 'node:module';

/**
 * QA (revision 3 follow-up): the hero search for "DJF-1005" (a cow's tag) asked "Cari di Sapi / Cari di Kambing",
 * offering "Kambing · 0 cocok". When only one species has matches there is nothing to choose: open that species.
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

beforeEach(() => {
    globalThis.window = { location: { origin: 'http://farm.test' } };
    globalThis.localStorage = { getItem: () => null, setItem() {} };
});

// registerSearchBox() registers once per page, so keep the factories from the first call.
const components = {};

async function heroSearch(q, detected) {
    const fakeAlpine = { data: (name, factory) => (components[name] = factory), magic() {}, directive() {}, store() {}, bind() {} };
    (await import(new URL('../../resources/js/components/search-box.js', import.meta.url).href)).registerSearchBox(fakeAlpine);
    const box = components.searchBox({ speciesRouting: true });
    const visited = [];
    Object.assign(box, { q, detected, go: (url) => visited.push(url), $nextTick() {}, $root: { querySelector: () => null } });

    return { box, visited };
}

describe('hero search species routing', () => {
    it('opens the only species that has matches instead of asking', async () => {
        const { box, visited } = await heroSearch('DJF-1005', { term: 'DJF-1005', species: null, counts: { cow: 1, goat: 0 } });

        await box.routeBySpecies();

        assert.deepEqual(visited, ['http://farm.test/sapi?q=DJF-1005']);
        assert.equal(box.choosing, false);
    });

    it('still asks when both species have matches', async () => {
        const { box, visited } = await heroSearch('qurban', { term: 'qurban', species: null, counts: { cow: 11, goat: 7 } });

        await box.routeBySpecies();

        assert.deepEqual(visited, []);
        assert.equal(box.choosing, true);
    });
});
