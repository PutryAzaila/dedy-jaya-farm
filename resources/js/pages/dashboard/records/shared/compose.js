/**
 * Merge Alpine component parts while keeping getters/setters intact
 * (object spread would evaluate getters once and freeze their values).
 *
 * @param {...object} parts
 * @returns {object}
 */
export function compose(...parts) {
    const target = {};

    for (const part of parts) {
        Object.defineProperties(target, Object.getOwnPropertyDescriptors(part));
    }

    return target;
}

/** Read <script type="application/json" id="…"> config rendered by the Blade shell. */
export function readConfig(id, fallback = {}) {
    const element = document.getElementById(id);

    if (!element) {
        return fallback;
    }

    try {
        return { ...fallback, ...JSON.parse(element.textContent) };
    } catch {
        return fallback;
    }
}

export const prefersReducedMotion = () => window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

/** Friendly message for a failed list load. */
export function loadErrorMessage(error, what = 'Data') {
    return error?.isNetwork || error?.isTimeout ? 'Koneksi bermasalah. Periksa sinyal internet lalu coba lagi.' : `${what} gagal dimuat. Coba lagi sebentar lagi.`;
}
