/**
 * Debounce + search request helpers shared by every search box, combobox and typeahead.
 * Dependency-free (no DOM, no api.js) so it can be unit-tested with `node --test`.
 *
 * Rules every search input follows (revision 3, G5):
 *  - wait SEARCH_DELAY (300 ms) after the last keystroke before asking the server;
 *  - abort the previous request when a new one starts (AbortController);
 *  - skip terms shorter than `minLength`;
 *  - never re-send the same (normalised) term twice in a row.
 */

export const SEARCH_DELAY = 300;

/**
 * Classic trailing debounce with cancel(), flush() and pending().
 *
 * @template {(...args: any[]) => any} T
 * @param {T} callback
 * @param {number} [wait]
 * @returns {T & { cancel: () => void, flush: () => any, pending: () => boolean }}
 */
export function debounce(callback, wait = SEARCH_DELAY) {
    let timer = null;
    let lastArgs = [];

    const debounced = (...args) => {
        lastArgs = args;
        clearTimeout(timer);
        timer = setTimeout(() => {
            timer = null;
            callback(...lastArgs);
        }, wait);
    };

    debounced.cancel = () => {
        clearTimeout(timer);
        timer = null;
    };

    debounced.flush = () => {
        if (timer === null) {
            return undefined;
        }

        debounced.cancel();

        return callback(...lastArgs);
    };

    debounced.pending = () => timer !== null;

    return debounced;
}

/** Trim and collapse whitespace; the value that is sent and compared. */
export function normalizeTerm(value) {
    return String(value ?? '')
        .replace(/\s+/g, ' ')
        .trim();
}

const isAbortError = (error) => error?.isAbort === true || error?.name === 'AbortError';

/**
 * Debounced, abortable, de-duplicated search requests.
 *
 *   const search = createSearch({
 *       request: (term, signal) => api.get('breeds', { q: term }, { signal, silent: true }),
 *       minLength: 2,
 *       onPendingChange: (busy) => (this.loading = busy),
 *   });
 *   const result = await search.run(this.query);   // null → superseded/aborted, ignore
 *   if (result && !result.short) this.items = result.data;
 *
 * run() resolves:
 *   null                                   superseded by a newer run, cancelled or aborted
 *   { term, data: null, short: true }      term shorter than minLength (nothing sent)
 *   { term, data, duplicate: true }        same term as the last result (nothing sent)
 *   { term, data, duplicate: false }       fresh server response
 * Request errors (other than aborts) reject.
 *
 * @param {{
 *   request: (term: string, signal: AbortSignal) => Promise<any>,
 *   delay?: number,
 *   minLength?: number,
 *   onPendingChange?: (pending: boolean) => void,
 * }} options
 */
export function createSearch({ request, delay = SEARCH_DELAY, minLength = 1, onPendingChange = null }) {
    let timer = null;
    let waiting = null;
    let controller = null;
    let inFlight = null;
    let last = null;
    let pendingState = false;

    const notify = () => {
        const next = timer !== null || controller !== null;

        if (next !== pendingState) {
            pendingState = next;
            onPendingChange?.(next);
        }
    };

    const key = (term) => term.toLocaleLowerCase('id');

    const settleWaiting = (value) => {
        waiting?.resolve(value);
        waiting = null;
    };

    const clearTimer = () => {
        clearTimeout(timer);
        timer = null;
    };

    const abort = () => {
        controller?.abort();
        controller = null;
        inFlight = null;
    };

    const execute = (term) => {
        abort();

        const mine = new AbortController();
        controller = mine;

        const promise = (async () => {
            try {
                const data = await request(term, mine.signal);

                if (controller !== mine) {
                    return null;
                }

                last = { key: key(term), term, data };

                return { term, data, duplicate: false };
            } catch (error) {
                if (mine.signal.aborted || isAbortError(error)) {
                    return null;
                }

                throw error;
            } finally {
                if (controller === mine) {
                    controller = null;
                    inFlight = null;
                }

                notify();
            }
        })();

        inFlight = { key: key(term), promise };
        notify();

        return promise;
    };

    return {
        /**
         * @param {string} value
         * @param {{ immediate?: boolean, force?: boolean }} [options]
         * @returns {Promise<null | { term: string, data: any, short?: boolean, duplicate?: boolean }>}
         */
        run(value, { immediate = false, force = false } = {}) {
            const term = normalizeTerm(value);
            clearTimer();
            settleWaiting(null);

            if (term.length < minLength) {
                abort();
                notify();

                return Promise.resolve({ term, data: null, short: true });
            }

            if (!force && inFlight && inFlight.key === key(term)) {
                notify();

                return inFlight.promise;
            }

            if (!force && !inFlight && last && last.key === key(term)) {
                notify();

                return Promise.resolve({ term, data: last.data, duplicate: true });
            }

            if (immediate || delay <= 0) {
                return execute(term);
            }

            return new Promise((resolve, reject) => {
                waiting = {
                    resolve,
                    start: () => {
                        waiting = null;
                        execute(term).then(resolve, reject);
                    },
                };
                timer = setTimeout(() => {
                    timer = null;
                    waiting?.start();
                }, delay);
                notify();
            });
        },

        /** Send a waiting (debounced) search now; resolves with its result (or the in-flight one). */
        flush() {
            if (timer !== null && waiting) {
                clearTimer();
                const current = waiting;
                current.start();

                return inFlight?.promise ?? Promise.resolve(null);
            }

            return inFlight?.promise ?? Promise.resolve(null);
        },

        /** Drop the waiting timer and abort the request in flight. */
        cancel() {
            clearTimer();
            settleWaiting(null);
            abort();
            notify();
        },

        /** Forget the last result so the same term is fetched again (e.g. after a create/delete). */
        reset() {
            last = null;
        },

        /** True while waiting for the pause or for the server. */
        get pending() {
            return timer !== null || controller !== null;
        },
    };
}
