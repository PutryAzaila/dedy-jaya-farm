import { api } from '../../lib/api';
import { registerSalesActions } from './sales/actions';

/**
 * /dashboard/penjualan — overview counters + tab lists (each tab is an `infiniteList`).
 * Lists and counters refresh on the window event 'sales-changed' fired by the action sheets.
 */
export default function init(Alpine) {
    registerSalesActions(Alpine);

    Alpine.data('salesPage', ({ permissions = {} } = {}) => ({
        permissions,
        overview: null,
        loadingOverview: true,
        overviewError: false,

        init() {
            this.loadOverview();
            window.addEventListener('sales-changed', () => this.loadOverview());
        },

        async loadOverview() {
            this.overviewError = false;

            try {
                const response = await api.get('sales-overview', null, { silent: true });
                this.overview = response?.data ?? null;
            } catch (error) {
                if (!error.isAbort) {
                    this.overview = null;
                    this.overviewError = true;
                }
            } finally {
                this.loadingOverview = false;
            }
        },
    }));
}
