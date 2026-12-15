import { describe, it } from 'node:test';
import assert from 'node:assert/strict';
import { registerHooks } from 'node:module';

/**
 * QA (revision 3 follow-up): right after "Simpan sapi" the console logged
 * "Cannot read properties of undefined (reading 'scrollIntoView')". The save button lives in
 * <template x-if="ready && !created">, which is removed once the animal is saved, so `$root` resolved from that
 * (now detached) element is undefined by the next tick. Scrolling must use the form's own root element.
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

function fakeDocument(formRoot) {
    return {
        cookie: '',
        getElementById: (id) => (id === 'animal-form' ? formRoot : null),
        querySelector: () => null,
    };
}

async function animalForm() {
    const components = {};
    const fakeAlpine = { data: (name, factory) => (components[name] = factory), magic() {}, directive() {}, store() {}, bind() {} };
    (await import(js('pages/dashboard/animals/form.js'))).default(fakeAlpine);

    return components.animalForm();
}

describe('animal form scrolling', () => {
    it('scrolls the form root even when called from an element that was removed (after a successful create)', async () => {
        const scrolled = [];
        const formRoot = { scrollIntoView: (options) => scrolled.push(options), querySelector: () => null };
        globalThis.document = fakeDocument(formRoot);
        globalThis.window = { matchMedia: () => ({ matches: false }), location: { search: '' } };

        const form = await animalForm();
        const ticks = [];
        Object.assign(form, { $root: undefined, $nextTick: (callback) => ticks.push(callback) });

        form.scrollTop();

        assert.doesNotThrow(() => ticks.splice(0).forEach((callback) => callback()));
        assert.equal(scrolled.length, 1);
        assert.equal(scrolled[0].block, 'start');
    });

    it('scrolls to the first error inside the form root', async () => {
        const invalid = { scrolled: false, scrollIntoView() { this.scrolled = true; } };
        const formRoot = { scrollIntoView() {}, querySelector: () => invalid };
        globalThis.document = fakeDocument(formRoot);
        globalThis.window = { matchMedia: () => ({ matches: false }), location: { search: '' } };

        const form = await animalForm();
        Object.assign(form, { $root: undefined, $nextTick: (callback) => callback() });

        form.focusFirstError();

        assert.equal(invalid.scrolled, true);
    });
});
