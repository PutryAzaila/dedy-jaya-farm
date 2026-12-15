import { notify } from './notify';

/**
 * Fetch wrapper for the JSON API (/api/v1) using Sanctum SPA cookie auth.
 *
 * - same-origin credentials, Accept: application/json, X-XSRF-TOKEN from cookie
 * - GET /sanctum/csrf-cookie before the first mutating call (and on 419, then retries once)
 * - 422 → ApiError with fieldErrors {field: 'first message'} and errors {field: [messages]}
 * - 401 → redirect to /dashboard/masuk?redirect=<current path>
 * - 409 {setup_required: true} or {code: 'setup_required'} → redirect to /setup
 * - 429 → toast with Retry-After
 * - network failure / timeout / 5xx → friendly toast (suppress with { silent: true })
 * - user aborts (AbortController) reject with ApiError where isAbort === true; ignore those.
 */

export const API_BASE = '/api/v1';
export const LOGIN_URL = '/dashboard/masuk';
export const SETUP_URL = '/setup';
const DEFAULT_TIMEOUT = 20000;
const MUTATING = new Set(['POST', 'PUT', 'PATCH', 'DELETE']);

let csrfPromise = null;
let csrfReady = false;

export class ApiError extends Error {
    /**
     * @param {string} message
     * @param {{status?: number, data?: any, isAbort?: boolean, isNetwork?: boolean, isTimeout?: boolean}} [details]
     */
    constructor(message, { status = 0, data = null, isAbort = false, isNetwork = false, isTimeout = false } = {}) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.data = data;
        this.code = data?.code ?? null;
        this.isAbort = isAbort;
        this.isNetwork = isNetwork;
        this.isTimeout = isTimeout;
        /** @type {Record<string, string[]>} */
        this.errors = data?.errors ?? {};
        /** @type {Record<string, string>} first message per field */
        this.fieldErrors = Object.fromEntries(
            Object.entries(this.errors).map(([field, messages]) => [field, Array.isArray(messages) ? messages[0] : String(messages)]),
        );
    }

    get isValidation() {
        return this.status === 422;
    }
}

function readCookie(name) {
    const match = document.cookie.split('; ').find((row) => row.startsWith(`${name}=`));

    return match ? decodeURIComponent(match.slice(name.length + 1)) : null;
}

/** Ensure the XSRF-TOKEN cookie exists (Sanctum). */
export function ensureCsrf(force = false) {
    if (!force && csrfReady && readCookie('XSRF-TOKEN')) {
        return Promise.resolve();
    }

    if (!force && csrfPromise) {
        return csrfPromise;
    }

    csrfPromise = fetch('/sanctum/csrf-cookie', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then(() => {
            csrfReady = true;
        })
        .finally(() => {
            csrfPromise = null;
        });

    return csrfPromise;
}

/** Build a URL: relative paths are prefixed with /api/v1, query objects are appended (null/''/undefined skipped). */
export function buildUrl(path, query = null) {
    const isAbsolute = /^https?:\/\//.test(path) || path.startsWith('/');
    const url = new URL(isAbsolute ? path : `${API_BASE}/${path.replace(/^\/+/, '')}`, window.location.origin);

    if (query) {
        for (const [key, value] of Object.entries(query)) {
            if (value === null || value === undefined || value === '') {
                continue;
            }

            if (Array.isArray(value)) {
                value.forEach((item) => url.searchParams.append(`${key}[]`, item));
            } else {
                url.searchParams.set(key, typeof value === 'boolean' ? Number(value) : value);
            }
        }
    }

    return url.toString();
}

function redirectToLogin() {
    if (window.location.pathname.startsWith(LOGIN_URL)) {
        return;
    }

    const back = window.location.pathname + window.location.search;
    window.location.assign(`${LOGIN_URL}?redirect=${encodeURIComponent(back)}`);
}

async function parseBody(response) {
    if (response.status === 204) {
        return null;
    }

    const type = response.headers.get('content-type') ?? '';

    if (type.includes('application/json')) {
        return response.json().catch(() => null);
    }

    return response.text().catch(() => null);
}

/**
 * Core request.
 *
 * @param {'GET'|'POST'|'PUT'|'PATCH'|'DELETE'} method
 * @param {string} path  e.g. 'animals' → /api/v1/animals, or absolute '/api/v1/…'
 * @param {{body?: any, query?: object, signal?: AbortSignal, timeout?: number, headers?: object, silent?: boolean, retried?: boolean}} [options]
 * @returns {Promise<any>} parsed JSON body (null for 204)
 */
export async function request(method, path, options = {}) {
    const { body, query, signal, timeout = DEFAULT_TIMEOUT, headers = {}, silent = false, retried = false } = options;
    const upperMethod = method.toUpperCase();

    if (MUTATING.has(upperMethod)) {
        await ensureCsrf();
    }

    const controller = new AbortController();
    let timedOut = false;
    const timer = setTimeout(() => {
        timedOut = true;
        controller.abort();
    }, timeout);
    const onAbort = () => controller.abort();
    signal?.addEventListener('abort', onAbort, { once: true });

    const isForm = body instanceof FormData;
    const finalHeaders = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...headers,
    };

    if (!isForm && body !== undefined && body !== null) {
        finalHeaders['Content-Type'] = 'application/json';
    }

    const xsrf = readCookie('XSRF-TOKEN');

    if (xsrf) {
        finalHeaders['X-XSRF-TOKEN'] = xsrf;
    }

    let response;

    try {
        response = await fetch(buildUrl(path, query), {
            method: upperMethod,
            credentials: 'same-origin',
            headers: finalHeaders,
            body: isForm ? body : body !== undefined && body !== null ? JSON.stringify(body) : undefined,
            signal: controller.signal,
        });
    } catch (error) {
        if (signal?.aborted) {
            throw new ApiError('Dibatalkan', { isAbort: true });
        }

        if (timedOut) {
            if (!silent) {
                notify.error('Koneksi lambat, permintaan terlalu lama. Coba lagi sebentar lagi.');
            }

            throw new ApiError('Waktu habis', { isTimeout: true });
        }

        if (!silent) {
            notify.error(
                navigator.onLine === false
                    ? 'Tidak ada sinyal internet. Periksa koneksi lalu coba lagi.'
                    : 'Gagal terhubung ke server. Coba lagi sebentar lagi.',
            );
        }

        throw new ApiError('Gagal terhubung', { isNetwork: true });
    } finally {
        clearTimeout(timer);
        signal?.removeEventListener('abort', onAbort);
    }

    const data = await parseBody(response);

    if (response.ok) {
        return data;
    }

    const status = response.status;
    const message = (data && typeof data === 'object' && data.message) || response.statusText || 'Terjadi kesalahan';

    if (status === 419 && !retried) {
        await ensureCsrf(true);

        return request(method, path, { ...options, retried: true });
    }

    if (status === 401) {
        redirectToLogin();
    } else if (status === 409 && (data?.code === 'setup_required' || data?.setup_required === true)) {
        window.location.assign(SETUP_URL);
    } else if (status === 429 && !silent) {
        const retryAfter = Number(response.headers.get('Retry-After'));
        notify.warn(
            retryAfter > 0
                ? `Terlalu banyak permintaan. Coba lagi dalam ${retryAfter} detik.`
                : 'Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.',
        );
    } else if (status === 403 && !silent) {
        notify.error(data?.message && data.message !== 'This action is unauthorized.' ? data.message : 'Anda tidak punya izin untuk tindakan ini.');
    } else if (status === 419 && !silent) {
        notify.error('Sesi habis. Muat ulang halaman lalu coba lagi.');
    } else if (status >= 500 && !silent) {
        notify.error('Terjadi gangguan di server. Coba lagi sebentar lagi.');
    }

    throw new ApiError(message, { status, data });
}

/**
 * Returns a function that aborts its previous in-flight request each time it is called
 * (ideal for live search). Aborted calls reject with ApiError.isAbort === true.
 *
 * @example const search = latest(); const res = await search('animals', { q });
 */
export function latest() {
    let controller = null;

    return (path, query = null, options = {}) => {
        controller?.abort();
        controller = new AbortController();

        return request('GET', path, { ...options, query, signal: controller.signal });
    };
}

export const api = {
    request,
    get: (path, query = null, options = {}) => request('GET', path, { ...options, query }),
    post: (path, body = {}, options = {}) => request('POST', path, { ...options, body }),
    put: (path, body = {}, options = {}) => request('PUT', path, { ...options, body }),
    patch: (path, body = {}, options = {}) => request('PATCH', path, { ...options, body }),
    delete: (path, options = {}) => request('DELETE', path, options),
    /** Multipart upload; Laravel needs _method spoofing for PUT/PATCH with files. */
    upload: (path, formData, { method = 'POST', ...options } = {}) => {
        if (method !== 'POST') {
            formData.set('_method', method);
        }

        return request('POST', path, { timeout: 120000, ...options, body: formData });
    },
    latest,
    ensureCsrf,
    buildUrl,
};

export default api;
