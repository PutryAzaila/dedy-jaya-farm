import { describe, it } from 'node:test';
import assert from 'node:assert/strict';
import { registerHooks } from 'node:module';
import { quickDateIso } from '../../resources/js/lib/format.js';

// The app's modules import siblings without the .js extension (Vite resolves them); let Node do the same.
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

/**
 * QA (revision 3 follow-up):
 *  - "Ubah / perpanjang" a booking due 22 Des, "+1 minggu" kept 22 Des: the chip counted from today, not the deadline.
 *  - "1 bulan lagi" was 30 days (15 Des → 14 Jan) instead of the same day next month.
 */
const now = new Date(2026, 11, 15, 9, 30);

describe('quickDateIso', () => {
    it('counts days from today without a base date', () => {
        assert.equal(quickDateIso(0, null, now), '2026-12-15');
        assert.equal(quickDateIso(7, null, now), '2026-12-22');
        assert.equal(quickDateIso(-1, null, now), '2026-12-14');
    });

    it('extends from a later base date, e.g. the current booking deadline', () => {
        assert.equal(quickDateIso(7, '2026-12-22', now), '2026-12-29');
        assert.equal(quickDateIso(14, '2026-12-22', now), '2027-01-05');
    });

    it('counts from today when the base date already passed', () => {
        assert.equal(quickDateIso(7, '2026-12-01', now), '2026-12-22');
    });

    it('treats "Nm" as calendar months, clamped to the last day of the month', () => {
        assert.equal(quickDateIso('1m', null, now), '2027-01-15');
        assert.equal(quickDateIso('3m', null, now), '2027-03-15');
        assert.equal(quickDateIso('1m', null, new Date(2027, 0, 31)), '2027-02-28');
        assert.equal(quickDateIso('1m', '2026-12-22', now), '2027-01-22');
    });

    it('accepts numeric strings as days', () => {
        assert.equal(quickDateIso('7', null, now), '2026-12-22');
    });
});

describe('date picker quick picks', () => {
    async function datePicker(config) {
        const components = {};
        const fakeAlpine = { data: (name, factory) => (components[name] = factory), magic() {}, directive() {}, store() {}, bind() {} };
        (await import(new URL('../../resources/js/components/form-controls.js', import.meta.url).href)).registerFormControls(fakeAlpine);
        const picker = components.uiDatePicker(config);
        Object.assign(picker, { $nextTick() {}, $dispatch() {}, closePanel() {}, open: false });

        return picker;
    }

    it('"+1 minggu" on a booking extends from its current deadline', async () => {
        const picker = await datePicker({ value: quickDateIso(7), min: 'today', defaultToday: false });
        picker.quickFrom = quickDateIso(7);

        picker.quick(7);

        assert.equal(picker.value, quickDateIso(14));
        assert.equal(picker.quickIso(7), quickDateIso(14));
    });

    it('counts from today without a base date', async () => {
        const picker = await datePicker({ value: null, min: 'today', defaultToday: false });

        picker.quick(7);

        assert.equal(picker.value, quickDateIso(7));
    });
});

describe('health schedule presets', () => {
    it('"1 bulan lagi" is the same day next month, not 30 days', async () => {
        const { SCHEDULE_PRESETS } = await import(new URL('../../resources/js/pages/dashboard/records/shared/health-form.js', import.meta.url).href);
        const month = SCHEDULE_PRESETS.find((preset) => preset.label === '1 bulan lagi');

        assert.equal(quickDateIso(month.offset, null, now), '2027-01-15');
    });
});
