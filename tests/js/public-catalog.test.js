import { describe, it, beforeEach } from 'node:test';
import assert from 'node:assert/strict';
import { registerHooks } from 'node:module';

/**
 * QA (revision 3 follow-up): on /sapi the "Saring" sheet's "Tampilkan 6 sapi" kept the sheet open and the unfiltered
 * cards on screen. The sheet form runs inside <x-ui.modal>'s `overlay` scope, which has a `show()` method; the catalog's
 * own `show(response)` (render the results) was shadowed by it, so apply() re-opened the sheet instead of rendering.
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

const js = (path) => new URL(`../../resources/js/${path}`, import.meta.url).href;

async function registered() {
    const components = {};
    const fakeAlpine = { data: (name, factory) => (components[name] = factory), magic() {}, directive() {}, store() {}, bind() {} };
    (await import(js('components/shared.js'))).registerComponents(fakeAlpine);
    (await import(js('pages/public/catalog.js'))).default(fakeAlpine);

    return components;
}

/** Alpine merges nested x-data scopes; the innermost scope (the modal's overlay) wins and methods run with `this` = the merge. */
function mergeScopes(...scopes) {
    const owner = (key) => scopes.find((scope) => key in scope);
    const proxy = new Proxy(
        {},
        {
            has: (target, key) => owner(key) !== undefined,
            get: (target, key) => {
                const scope = owner(key);

                return scope === undefined ? undefined : Reflect.get(scope, key, proxy);
            },
            set: (target, key, value) => Reflect.set(owner(key) ?? scopes[scopes.length - 1], key, value),
        },
    );

    return proxy;
}

const config = { species: 'cow', noun: 'sapi', basePath: '/sapi', q: '', filters: {}, page: 1, lastPage: 1, total: 20, ssrCount: 20 };
const filtered = { data: [1, 2, 3, 4, 5, 6].map((id) => ({ id })), meta: { current_page: 1, last_page: 1, total: 6 }, interpretation: [] };

beforeEach(() => {
    globalThis.window = { location: { origin: 'http://farm.test', pathname: '/sapi', search: '' }, history: { state: null, replaceState() {} } };
    globalThis.document = { cookie: '' };
    globalThis.navigator ??= { onLine: true };
    globalThis.fetch = async () => ({ ok: true, status: 200, headers: new Map([['content-type', 'application/json']]), json: async () => filtered });
});

describe('species catalog filter sheet', () => {
    it('has no member that the filter sheet overlay scope would shadow', async () => {
        const { overlay, speciesCatalog } = await registered();
        const overlayKeys = Object.getOwnPropertyNames(overlay({ name: 'saring-ternak' }));
        const shadowed = Object.getOwnPropertyNames(speciesCatalog(config)).filter((key) => overlayKeys.includes(key) && !['init', 'destroy'].includes(key));

        assert.deepEqual(shadowed, []);
    });

    it('renders the filtered list when the sheet is submitted', async () => {
        const { overlay, speciesCatalog } = await registered();
        const catalog = speciesCatalog(config);
        catalog.$watch = () => {};
        catalog.init();
        const sheet = overlay({ name: 'saring-ternak', open: true });
        sheet.$dispatch = () => {};
        const scope = mergeScopes(sheet, catalog);

        catalog.form.gender = 'jantan';
        await scope.apply();

        assert.equal(catalog.items.length, 6);
        assert.equal(catalog.showServerCards, false);
        assert.equal(catalog.total, 6);
        assert.equal(sheet.open, true, 'apply() itself must not touch the sheet; the form closes it');
    });
});
