import { describe, it } from 'node:test';
import assert from 'node:assert/strict';
import { registerHooks } from 'node:module';

/**
 * Revision 3 · D6: booking / sale / QR actions run inside <x-ui.modal>, whose `overlay` Alpine scope sits between
 * the page component and the buttons. Alpine merges the scopes, so any overlay key (`payload`, `open`, `name`, …)
 * shadows a page key of the same name. A `payload()` method on salesActions was shadowed by overlay's
 * `payload: null`, so every "Ya, booking sekarang" / "Ya, tandai terjual" / cancel / confirm / reject / correction
 * failed with "Gagal menyimpan karena gangguan di server" before any request was sent.
 */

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

const js = (path) => new URL(`../../resources/js/${path}`, import.meta.url).href;

async function registered() {
    const components = {};
    const fakeAlpine = {
        data: (name, factory) => (components[name] = factory),
        magic() {},
        directive() {},
        // Page modules call Alpine.store('confirm') on the Alpine they were registered with.
        store: (name) => globalThis.testStores?.[name],
        bind() {},
    };

    (await import(js('components/shared.js'))).registerComponents(fakeAlpine);
    (await import(js('components/form-controls.js'))).registerFormControls(fakeAlpine);
    (await import(js('pages/dashboard/sales/actions.js'))).registerSalesActions(fakeAlpine);
    (await import(js('pages/dashboard/qr/index.js'))).default(fakeAlpine);

    return components;
}

const keys = (object) => Object.getOwnPropertyNames(object);

describe('modal scope collisions', () => {
    it('salesActions has no member that the modal overlay scope would shadow', async () => {
        const { overlay, salesActions } = await registered();
        const overlayKeys = keys(overlay({ name: 'sales-sell' }));
        const shadowed = keys(salesActions({})).filter((key) => overlayKeys.includes(key) && key !== 'init');

        assert.deepEqual(shadowed, []);
    });

    it('qrPage has no member that the modal overlay scope would shadow', async () => {
        const { overlay, qrPage } = await registered();
        const overlayKeys = keys(overlay({ name: 'qr-buat' }));
        const page = qrPage({ printUrl: '/dashboard/qr/cetak' });
        const shadowed = keys(page).filter((key) => overlayKeys.includes(key) && key !== 'init');

        assert.deepEqual(shadowed, []);
    });

    it('salesActions builds the request body for every action', async () => {
        const { salesActions } = await registered();
        const sheet = salesActions({});

        Object.assign(sheet, { active: 'sell', animal: { id: 27 }, booking: null });
        sheet.form = { buyer_name: ' Pak Uji ', buyer_whatsapp: '0812 3456 7001', buyer_address: '', sale_amount: '25000000', sold_at: '2026-12-15', note: '' };

        assert.deepEqual(sheet.endpoint(), ['post', 'animals/27/sale']);
        assert.deepEqual(sheet.requestBody(), {
            sale_amount: 25000000,
            sold_at: '2026-12-15',
            note: null,
            buyer_name: 'Pak Uji',
            buyer_whatsapp: '0812 3456 7001',
            buyer_address: null,
        });
    });
});

describe('sales confirmations (G2)', () => {
    const fakeConfirm = (answer) => {
        const calls = [];

        return {
            calls,
            ask: async (options) => (calls.push(['ask', options]), answer),
            askReason: async (options) => (calls.push(['askReason', options]), answer ? 'Pembeli tidak jadi membeli' : null),
        };
    };

    async function sheetFor(action, confirm, extra = {}) {
        const { salesActions } = await registered();
        const sheet = salesActions({});
        sheet.$store = { confirm };
        sheet.load({ action, animal: { id: 27, display_name: 'Mamat', tag_number: 'DJK-2003' }, ...extra });
        let submitted = 0;
        sheet.submit = async () => submitted++;

        return { sheet, submitted: () => submitted };
    }

    it('asks with a summary before marking an animal sold, and saves only after "Ya"', async () => {
        const confirm = fakeConfirm(true);
        const { sheet, submitted } = await sheetFor('sell', confirm);
        Object.assign(sheet.form, { buyer_name: 'Pak Uji', buyer_whatsapp: '081234567001', sale_amount: 25000000 });

        await sheet.save();

        assert.equal(confirm.calls.length, 1);
        assert.equal(confirm.calls[0][0], 'ask');
        assert.equal(confirm.calls[0][1].title, 'Tandai ternak ini terjual?');
        assert.deepEqual(confirm.calls[0][1].details.map((detail) => detail.label), ['Ternak', 'Pembeli', 'Harga jual', 'Tanggal jual']);
        assert.equal(confirm.calls[0][1].details[0].value, 'Mamat · DJK-2003');
        assert.equal(submitted(), 1);
    });

    it('does not save when the confirmation is cancelled', async () => {
        const confirm = fakeConfirm(false);
        const { sheet, submitted } = await sheetFor('book', confirm);
        Object.assign(sheet.form, { buyer_name: 'Pak Uji', buyer_whatsapp: '081234567001', down_payment: 2000000 });

        await sheet.save();

        assert.equal(confirm.calls.length, 1);
        assert.equal(submitted(), 0);
    });

    it('does not ask while the form still has errors', async () => {
        const confirm = fakeConfirm(true);
        const { sheet, submitted } = await sheetFor('sell', confirm);

        await sheet.save();

        assert.equal(confirm.calls.length, 0);
        assert.equal(submitted(), 0);
        assert.ok(sheet.errors.sale_amount);
        assert.ok(sheet.errors.buyer_name);
    });

    it('selling to the buyer who booked shows the remaining amount and sends no buyer fields', async () => {
        const confirm = fakeConfirm(true);
        const booking = { id: 5, down_payment: 5000000, buyer: { name: 'Bu Sari' } };
        const { sheet } = await sheetFor('sell', confirm, { booking });
        sheet.form.sale_amount = 25000000;

        await sheet.save();

        const labels = confirm.calls[0][1].details.map((detail) => detail.label);
        assert.ok(labels.includes('Sisa pembayaran'));
        assert.equal(confirm.calls[0][1].details[1].value, 'Bu Sari');
        assert.equal('buyer_name' in sheet.requestBody(), false);
    });

    it('extending a booking saves without an extra question', async () => {
        const confirm = fakeConfirm(true);
        const { sheet, submitted } = await sheetFor('edit-booking', confirm, { booking: { id: 5, down_payment: 5000000, expires_at: '2026-12-20' } });

        await sheet.save();

        assert.equal(confirm.calls.length, 0);
        assert.equal(submitted(), 1);
    });

    for (const [action, key, path, label] of [
        ['cancel-booking', 'booking', 'bookings/5/cancel', 'Kenapa dibatalkan?'],
        ['reject-request', 'request', 'booking-requests/5/reject', 'Kenapa ditolak?'],
        ['correct-sale', 'sale', 'sales/5/correction', 'Alasan pembatalan'],
    ]) {
        it(`${action} uses the shared confirm dialog with a required reason`, async () => {
            const { salesActions } = await registered();
            const sheet = salesActions({});
            const confirm = fakeConfirm(false);
            sheet.$store = { confirm };

            await sheet.start({ action, [key]: { id: 5, animal: { display_name: 'Mamat', tag_number: 'DJK-2003' }, buyer: { name: 'Bu Sari' } } });

            assert.equal(confirm.calls.length, 1);
            const [method, options] = confirm.calls[0];
            assert.equal(method, 'askReason');
            assert.equal(options.tone, 'danger');
            assert.equal(options.reason.label, label);
            assert.equal(typeof options.action, 'function');
            assert.deepEqual(sheet.endpoint(action, { id: 5 }), ['post', path]);
            assert.equal(sheet.active, null, 'No sheet is opened for reason-only actions.');
        });
    }
});

describe('returning buyer with a different name (QA follow-up)', () => {
    /**
     * A walk-in sale typed "Uji Coba Format Lain" with the WhatsApp of the saved buyer "Pak Uji Coba". The buyer row is
     * shared by every booking and sale, so saving renames them everywhere; the summary must say so before "Ya".
     */
    const savedBuyer = { id: 9, name: 'Pak Uji Coba', whatsapp: '6281234567001', whatsapp_display: '0812-3456-7001', address: null };

    async function sellSheet(confirm) {
        const { salesActions } = await registered();
        const sheet = salesActions({});
        sheet.$store = { confirm };
        sheet.load({ action: 'sell', animal: { id: 27, display_name: 'Mamat', tag_number: 'DJK-2003' } });
        sheet.submit = async () => {};
        Object.assign(sheet.form, { buyer_name: 'Uji Coba Format Lain', buyer_whatsapp: '+62 812-3456-7001', sale_amount: 25000000 });

        return sheet;
    }

    const asking = () => {
        const calls = [];

        return { calls, ask: async (options) => (calls.push(options), true) };
    };

    it('finds the saved buyer by the normalized WhatsApp number', async () => {
        const requests = [];
        globalThis.window = { location: { origin: 'http://farm.test', pathname: '/dashboard/penjualan', search: '' } };
        globalThis.document = { cookie: '' };
        globalThis.fetch = async (url) => {
            requests.push(String(url));
            const data = [{ ...savedBuyer, id: 3, whatsapp: '6281234567001999' }, savedBuyer];

            return { ok: true, status: 200, headers: new Map([['content-type', 'application/json']]), json: async () => ({ data }) };
        };
        const { salesActions } = await registered();
        const sheet = salesActions({});

        assert.equal((await sheet.findBuyerByWhatsapp('+62 812-3456-7001'))?.id, 9);
        assert.match(requests[0], /sales\/buyers\?search=6281234567001$/);
        assert.equal(await sheet.findBuyerByWhatsapp('0812'), null, 'Too short: nothing is looked up.');
        assert.equal(requests.length, 1);
    });

    it('warns in the summary that the saved name will be replaced', async () => {
        const confirm = asking();
        const sheet = await sellSheet(confirm);
        sheet.findBuyerByWhatsapp = async () => savedBuyer;

        await sheet.save();

        const options = confirm.calls[0];
        assert.deepEqual(options.details.find((detail) => detail.label === 'Nama pembeli'), { label: 'Nama pembeli', value: 'Diganti dari Pak Uji Coba' });
        assert.match(options.message, /sudah tercatat atas nama Pak Uji Coba/);
    });

    it('does not warn when the name matches or the buyer is new', async () => {
        for (const found of [{ ...savedBuyer, name: 'uji coba format lain ' }, null]) {
            const confirm = asking();
            const sheet = await sellSheet(confirm);
            sheet.findBuyerByWhatsapp = async () => found;

            await sheet.save();

            assert.equal(confirm.calls[0].details.some((detail) => detail.label === 'Nama pembeli'), false);
            assert.doesNotMatch(confirm.calls[0].message, /sudah tercatat/);
        }
    });
});

describe('QR confirmations (G2)', () => {
    async function pageWith(answer) {
        const { qrPage } = await registered();
        const page = qrPage({ printUrl: '/dashboard/qr/cetak' });
        const calls = [];
        globalThis.testStores = { confirm: { ask: async (options) => (calls.push(options), answer) } };
        page.closeSheet = () => {};

        return { page, calls };
    }

    it('asks before creating QR labels in bulk and creates nothing when cancelled', async () => {
        const { page, calls } = await pageWith(false);
        page.bulkCount = 8;
        page.stats = { next_code: 'Q009' };

        await page.createBlank();

        assert.equal(calls.length, 1);
        assert.equal(calls[0].title, 'Buat 8 QR kosong?');
        assert.deepEqual(calls[0].details, [{ label: 'Jumlah', value: '8 label' }, { label: 'Kode', value: 'Q009 sampai Q016' }]);
        assert.equal(page.busy, false);
    });

    for (const [method, args, title, tone] of [
        ['release', () => [{ id: 1, code: 'Q001', animal: { display_name: 'Mamat', tag_number: 'DJK-2003' } }], 'Lepas QR Q001?', 'danger'],
        ['remove', () => [{ id: 1, code: 'Q001', animal: null }], 'Hapus QR Q001?', 'danger'],
        ['assignTo', () => [{ id: 1, code: 'Q001', animal: { display_name: 'Bima' } }, { id: 9, display_name: 'Mamat' }], 'Pindahkan QR?', undefined],
        ['createForAnimal', () => [{ id: 9, display_name: 'Mamat' }], 'Buat & pasang QR?', undefined],
    ]) {
        it(`${method} asks before changing anything`, async () => {
            const { page, calls } = await pageWith(false);

            await page[method](...args());

            assert.equal(calls.length, 1);
            assert.equal(calls[0].title, title);
            assert.equal(calls[0].tone, tone);
        });
    }
});

describe('combobox change event', () => {
    it('fires from the component root, so a keyboard pick reaches parent @change listeners', async () => {
        const { uiCombobox } = await registered();
        const root = new EventTarget();
        const input = new EventTarget();
        const heard = [];

        root.addEventListener('change', (event) => heard.push(event.detail));
        // The inner input stops its own change events (@change.stop); $dispatch from a keydown handler fires there.
        input.addEventListener('change', (event) => event.stopPropagation());

        const combobox = uiCombobox({ url: 'sales/animal-options', labelKey: 'display_name' });
        Object.assign(combobox, { $root: root, $el: input, $dispatch: (name, detail) => input.dispatchEvent(new CustomEvent(name, { detail })), $nextTick: () => {}, $refs: {} });

        combobox.choose({ value: 27, label: 'Mamat' });

        assert.equal(heard.length, 1);
        assert.equal(heard[0].value, 27);
        assert.equal(heard[0].option.label, 'Mamat');
    });
});

describe('animal label in confirmations', () => {
    it('does not repeat the tag number of an unnamed animal', async () => {
        const { animalText } = await import(js('pages/dashboard/sales/actions.js'));

        assert.equal(animalText({ display_name: 'Mamat', tag_number: 'DJK-2003' }), 'Mamat · DJK-2003');
        assert.equal(animalText({ display_name: 'Sapi DJF-1002', tag_number: 'DJF-1002' }), 'Sapi DJF-1002');
        assert.equal(animalText(null), '');

        const { animalLabel } = await import(js('pages/dashboard/qr/shared.js'));

        assert.equal(animalLabel({ display_name: 'Sapi DJF-1002', tag_number: 'DJF-1002' }), 'Sapi DJF-1002');
        assert.equal(animalLabel({ display_name: 'Bima', tag_number: 'DJF-1001' }), 'Bima · DJF-1001');
    });
});
