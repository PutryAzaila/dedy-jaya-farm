import { describe, it } from 'node:test';
import assert from 'node:assert/strict';
import { registerHooks } from 'node:module';

/**
 * QA (revision 3 follow-up): on /sapi "Urutkan" applied one step late. <x-form.select x-model="form.sort" @change="apply()">
 * dispatched `change` synchronously, before Alpine synced x-modelable to the parent's x-model, so apply() read the old
 * sort. Every custom control must dispatch `change` only after that sync (Alpine's nextTick).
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

async function controls() {
    const components = {};
    const fakeAlpine = { data: (name, factory) => (components[name] = factory), magic() {}, directive() {}, store() {}, bind() {} };
    (await import(js('components/form-controls.js'))).registerFormControls(fakeAlpine);

    return components;
}

/** Alpine magics on a bare component: $nextTick callbacks wait in a queue until flush(). */
function mount(component) {
    const ticks = [];
    const events = [];
    Object.assign(component, {
        $nextTick: (callback) => ticks.push(callback),
        $dispatch: (name, detail) => events.push({ name, detail }),
        $refs: {},
        $el: null,
        $root: null,
        closePanel() {},
        openPanel() {},
    });

    return {
        events,
        flush: () => ticks.splice(0).forEach((callback) => callback()),
    };
}

describe('custom controls dispatch change after x-model sync', () => {
    it('uiSelect waits for the next tick before dispatching change', async () => {
        const { uiSelect } = await controls();
        const select = uiSelect({ value: '', options: { '': 'Paling sesuai', harga_tertinggi: 'Harga termahal' } });
        const { events, flush } = mount(select);

        select.choose(select.options[1]);

        assert.equal(select.value, 'harga_tertinggi');
        assert.deepEqual(events, []);

        flush();

        assert.equal(events.length, 1);
        assert.equal(events[0].name, 'change');
        assert.equal(events[0].detail.value, 'harga_tertinggi');
    });

    it('uiMultiSelect waits for the next tick before dispatching change', async () => {
        const { uiMultiSelect } = await controls();
        const multi = uiMultiSelect({ value: [], options: { a: 'A', b: 'B' } });
        const { events, flush } = mount(multi);

        multi.toggleOption(multi.options[0]);
        assert.deepEqual(events, []);

        flush();
        assert.deepEqual(events.map((event) => event.detail.value), [['a']]);
    });

    it('uiDatePicker waits for the next tick before dispatching change', async () => {
        const { uiDatePicker } = await controls();
        const picker = uiDatePicker({ value: '2026-12-15', clearable: true });
        const { events, flush } = mount(picker);

        picker.clear();
        assert.deepEqual(events, []);

        flush();
        assert.deepEqual(events.map((event) => event.detail.value), [null]);
    });
});

describe('uiNumberStepper empty value (QA follow-up)', () => {
    it('shows an empty field, not "0", when the parent model is an empty string', async () => {
        const { uiNumberStepper } = await controls();
        const stepper = uiNumberStepper({ value: '', min: 1, step: 0.5 });
        let watcher = null;
        Object.assign(stepper, { $watch: (key, callback) => (watcher = callback), $dispatch() {}, $nextTick() {} });

        stepper.init();
        assert.equal(stepper.text, '');

        stepper.value = '';
        watcher('');
        assert.equal(stepper.text, '');
        assert.equal(stepper.format(''), '');
        assert.equal(stepper.format(350), '350');
    });
});
