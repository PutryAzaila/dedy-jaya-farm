import { api } from './api';
import { notify } from './notify';
import { BULK_LIMIT, bulkResultToast } from './selection';

/**
 * Run a bulk action: confirmation dialog first (count + consequences), the dialog performs the
 * POST (spinner, errors stay inside), then a summary toast "5 berhasil, 2 dilewati" with the
 * per-item reasons as expandable details. Resolves the response data, or null when cancelled.
 *
 * @param {import('alpinejs').Alpine} Alpine
 * @param {{url: string, ids: number[], payload?: object, title: string, message?: string,
 *          confirmText?: string, tone?: 'primary'|'danger', details?: {label: string, value: string}[]}} options
 */
export async function runBulkAction(Alpine, { url, ids, payload = {}, title, message = '', confirmText = 'Ya, lanjutkan', tone = 'primary', details = [] }) {
    if (!ids.length) {
        return null;
    }

    if (ids.length > BULK_LIMIT) {
        notify.warn(`Paling banyak ${BULK_LIMIT} sekaligus. Kurangi pilihannya.`);

        return null;
    }

    let response = null;

    const confirmed = await Alpine.store('confirm').ask({
        title,
        message,
        confirmText,
        tone,
        details: [{ label: 'Jumlah dipilih', value: String(ids.length) }, ...details],
        action: async () => {
            response = await api.post(url, { ...payload, ids }, { silent: true });
        },
    });

    if (!confirmed || !response) {
        return null;
    }

    const toast = bulkResultToast(response);
    notify({ ...toast, message: toast.message || `${ids.length} berhasil, 0 dilewati.` });

    return response.data ?? null;
}
