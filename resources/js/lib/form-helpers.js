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

/**
 * Plain-language password strength for a hint under the field.
 *
 * @returns {{level: number, label: string, tone: string}} level 0 (empty) to 3
 */
export function passwordStrength(value = '') {
    const text = String(value);

    if (!text) {
        return { level: 0, label: '', tone: 'text-ink-muted' };
    }

    const variety = [/[a-z]/, /[A-Z]/, /\d/, /[^A-Za-z0-9]/].filter((pattern) => pattern.test(text)).length;

    if (text.length < 8) {
        return { level: 1, label: 'Terlalu pendek. Minimal 8 karakter.', tone: 'text-danger-700' };
    }

    if (text.length >= 12 || variety >= 3) {
        return { level: 3, label: 'Kuat. Sulit ditebak orang lain.', tone: 'text-success-700' };
    }

    return { level: 2, label: 'Cukup. Tambah angka atau huruf besar agar lebih kuat.', tone: 'text-warn-700' };
}

/** "0812 3456 7890" → "+62 812 3456 7890" style preview; null when not enough digits. */
export function whatsappPreview(value = '') {
    let digits = String(value).replace(/\D/g, '');

    if (digits.startsWith('0')) {
        digits = `62${digits.slice(1)}`;
    } else if (digits.startsWith('8')) {
        digits = `62${digits}`;
    }

    if (digits.length < 10) {
        return null;
    }

    return { digits, label: `+${digits.slice(0, 2)} ${digits.slice(2, 5)}-${digits.slice(5, 9)}-${digits.slice(9)}`.replace(/-$/, '') };
}
