/**
 * Small helpers shared by the auth / setup / RBAC page modules (not a page itself).
 */

/** Collapse "field.0" style keys (array items) onto their parent field: { role_ids: '…' }. */
export function flattenFieldErrors(fieldErrors = {}) {
    const result = {};

    for (const [key, message] of Object.entries(fieldErrors)) {
        const field = key.split('.')[0];
        result[field] ??= message;
    }

    return result;
}

/** Friendly message for a failed request that is not a validation error. */
export function failureMessage(error, fallback = 'Gagal menyimpan. Periksa sinyal internet lalu coba lagi.') {
    if (error?.status === 429) {
        return 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.';
    }

    if (error?.status === 403) {
        return error.message && error.message !== 'This action is unauthorized.' ? error.message : 'Anda tidak punya izin untuk tindakan ini.';
    }

    return fallback;
}

/** "Budi Santoso" → "BS". */
export function initials(name = '') {
    return (
        String(name)
            .trim()
            .split(/\s+/)
            .filter(Boolean)
            .slice(0, 2)
            .map((part) => part[0].toUpperCase())
            .join('') || '?'
    );
}

export const isEmail = (value) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(value).trim());
