import { afterEach, beforeEach, describe, it, mock } from 'node:test';
import assert from 'node:assert/strict';
import { SEARCH_DELAY, createSearch, debounce, normalizeTerm } from '../../resources/js/lib/debounce.js';

const flush = () => new Promise((resolve) => setImmediate(resolve));

describe('debounce', () => {
    beforeEach(() => mock.timers.enable({ apis: ['setTimeout'] }));
    afterEach(() => mock.timers.reset());

    it('defaults to the shared 300 ms search delay', () => {
        assert.equal(SEARCH_DELAY, 300);
    });

    it('runs once with the latest arguments after the pause', () => {
        const calls = [];
        const debounced = debounce((value) => calls.push(value));

        debounced('s');
        mock.timers.tick(100);
        debounced('sa');
        mock.timers.tick(100);
        debounced('sap');
        mock.timers.tick(299);
        assert.deepEqual(calls, []);

        mock.timers.tick(1);
        assert.deepEqual(calls, ['sap']);
    });

    it('can be cancelled and flushed', () => {
        const calls = [];
        const debounced = debounce((value) => calls.push(value), 200);

        debounced('a');
        assert.equal(debounced.pending(), true);
        debounced.cancel();
        mock.timers.tick(500);
        assert.deepEqual(calls, []);
        assert.equal(debounced.pending(), false);

        debounced('b');
        debounced.flush();
        assert.deepEqual(calls, ['b']);
        mock.timers.tick(500);
        assert.deepEqual(calls, ['b']);
    });
});

describe('normalizeTerm', () => {
    it('trims and collapses whitespace', () => {
        assert.equal(normalizeTerm('  sapi   limousin '), 'sapi limousin');
        assert.equal(normalizeTerm(null), '');
    });
});

describe('createSearch', () => {
    beforeEach(() => mock.timers.enable({ apis: ['setTimeout'] }));
    afterEach(() => mock.timers.reset());

    function fakeRequest() {
        const calls = [];
        const request = (term, signal) => {
            calls.push({ term, signal });

            return new Promise((resolve, reject) => {
                signal.addEventListener('abort', () => reject(Object.assign(new Error('aborted'), { name: 'AbortError' })));
                calls.at(-1).resolve = resolve;
            });
        };

        return { calls, request };
    }

    it('sends one request per pause instead of one per keystroke', async () => {
        const { calls, request } = fakeRequest();
        const search = createSearch({ request });

        search.run('s');
        search.run('sa');
        search.run('sap');
        search.run('sapi');
        assert.equal(calls.length, 0);

        mock.timers.tick(300);
        assert.equal(calls.length, 1);
        assert.equal(calls[0].term, 'sapi');
    });

    it('resolves superseded runs with null and the latest run with the data', async () => {
        const { calls, request } = fakeRequest();
        const search = createSearch({ request });

        const first = search.run('kam');
        const second = search.run('kambing');
        mock.timers.tick(300);
        calls[0].resolve(['Kambing PE']);

        assert.equal(await first, null);
        assert.deepEqual(await second, { term: 'kambing', data: ['Kambing PE'], duplicate: false });
    });

    it('aborts the in-flight request when a newer search starts', async () => {
        const { calls, request } = fakeRequest();
        const search = createSearch({ request });

        const first = search.run('sapi');
        mock.timers.tick(300);
        const second = search.run('sapi bali');
        mock.timers.tick(300);

        assert.equal(calls[0].signal.aborted, true);
        assert.equal(await first, null);
        calls[1].resolve(['Sapi Bali']);
        assert.equal((await second).term, 'sapi bali');
    });

    it('skips terms shorter than the minimum length and cancels pending work', async () => {
        const { calls, request } = fakeRequest();
        const search = createSearch({ request, minLength: 2 });

        search.run('sapi');
        const short = await search.run('s');
        mock.timers.tick(1000);

        assert.deepEqual(short, { term: 's', data: null, short: true });
        assert.equal(calls.length, 0);
    });

    it('ignores a repeated query and reuses the last result', async () => {
        const { calls, request } = fakeRequest();
        const search = createSearch({ request });

        const first = search.run('Sapi ');
        mock.timers.tick(300);
        calls[0].resolve(['A']);
        await first;

        const repeat = await search.run(' sapi');
        mock.timers.tick(1000);

        assert.equal(calls.length, 1);
        assert.deepEqual(repeat, { term: 'sapi', data: ['A'], duplicate: true });
    });

    it('re-sends a repeated query when forced or after reset', async () => {
        const { calls, request } = fakeRequest();
        const search = createSearch({ request });

        const first = search.run('sapi');
        mock.timers.tick(300);
        calls[0].resolve(['A']);
        await first;

        const forced = search.run('sapi', { force: true });
        mock.timers.tick(300);
        assert.equal(calls.length, 2);
        calls[1].resolve(['B']);
        await forced;

        search.reset();
        search.run('sapi');
        mock.timers.tick(300);
        assert.equal(calls.length, 3);
    });

    it('runs immediately when asked (Enter) and via flush()', async () => {
        const { calls, request } = fakeRequest();
        const search = createSearch({ request });

        search.run('sapi', { immediate: true });
        assert.equal(calls.length, 1);

        const waiting = search.run('kambing');
        assert.equal(search.pending, true);
        const flushed = search.flush();
        assert.equal(calls.length, 2);
        calls[1].resolve(['K']);
        assert.deepEqual(await flushed, { term: 'kambing', data: ['K'], duplicate: false });
        assert.deepEqual(await waiting, { term: 'kambing', data: ['K'], duplicate: false });
        await flush();
        assert.equal(search.pending, false);
    });

    it('cancel() stops the pending timer and aborts the request', async () => {
        const { calls, request } = fakeRequest();
        const search = createSearch({ request });

        const pending = search.run('sapi');
        search.cancel();
        mock.timers.tick(1000);

        assert.equal(calls.length, 0);
        assert.equal(await pending, null);
        assert.equal(search.pending, false);
    });

    it('passes request errors through to the caller', async () => {
        const search = createSearch({ request: () => Promise.reject(new Error('Server error')) });

        const run = search.run('sapi', { immediate: true });

        await assert.rejects(run, /Server error/);
    });

    it('notifies onPendingChange so components can show a spinner', async () => {
        const states = [];
        const { calls, request } = fakeRequest();
        const search = createSearch({ request, onPendingChange: (pending) => states.push(pending) });

        const run = search.run('sapi');
        mock.timers.tick(300);
        calls[0].resolve([]);
        await run;
        await flush();

        assert.deepEqual(states, [true, false]);
    });
});
