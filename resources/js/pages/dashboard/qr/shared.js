/**
 * Helpers shared by the QR page and the animal detail "QR" tab.
 */

/** First message of a 422/business-rule error (or a friendly fallback). */
export function errorMessage(error, fallback = 'Gagal menyimpan. Coba lagi.') {
    if (error?.isNetwork || error?.isTimeout) {
        return 'Koneksi bermasalah. Periksa sinyal lalu coba lagi.';
    }

    const errors = error?.data?.errors;

    if (errors && typeof errors === 'object') {
        const first = Object.values(errors).flat()[0];

        if (first) {
            return first;
        }
    }

    return error?.data?.message || fallback;
}

/** "Bima · DJF-1001" style label (an unnamed animal's display name already is "Sapi DJF-1001"). */
export function animalLabel(animal) {
    const name = animal?.display_name ?? '';
    const tag = animal?.tag_number ?? '';

    return tag && !name.includes(tag) ? [name, tag].filter(Boolean).join(' · ') : name || tag;
}

/** Print page URL for the given tag ids (empty = every attached tag). */
export function printLink(base, ids = []) {
    const url = new URL(base, window.location.origin);
    ids.forEach((id) => url.searchParams.append('ids[]', id));

    return url.pathname + url.search;
}

/** "Dipindai 12× · 3× dalam 30 hari terakhir" */
export function scanText(scans, recent) {
    if (!scans) {
        return 'Belum pernah dipindai';
    }

    return recent ? `Dipindai ${scans}× · ${recent}× dalam 30 hari terakhir` : `Dipindai ${scans}×`;
}
