import { api } from '../../lib/api';
import { barChart } from '../../lib/charts';
import { rupiah, rupiahShort } from '../../lib/format';

/**
 * Dashboard home "Hari ini" (data-page="dashboard/home").
 * Loads GET /api/v1/dashboard/today and /api/v1/dashboard/stats in parallel; the revenue
 * chart (Chart.js, lazy) is drawn only when it scrolls into view.
 */
export default function init(Alpine) {
    Alpine.data('dashboardHome', ({ canSeeDashboard = true } = {}) => ({
        today: null,
        stats: null,
        loading: { today: canSeeDashboard, stats: canSeeDashboard },
        errors: { today: false, stats: false },
        chartReady: false,

        init() {
            if (!canSeeDashboard) {
                return;
            }

            this.loadToday();
            this.loadStats();

            // Refresh quietly when the farmer comes back to the app (e.g. after recording in another tab).
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible' && this.today) {
                    this.loadToday({ quiet: true });
                }
            });
        },

        async loadToday({ quiet = false } = {}) {
            this.loading.today = !quiet;
            this.errors.today = false;

            try {
                const response = await api.get('dashboard/today', null, { silent: true });
                this.today = response.data;
            } catch (error) {
                if (!error.isAbort && !quiet) {
                    this.errors.today = true;
                }
            } finally {
                this.loading.today = false;
            }
        },

        async loadStats() {
            this.loading.stats = true;
            this.errors.stats = false;
            this.chartReady = false;

            try {
                const response = await api.get('dashboard/stats', null, { silent: true });
                this.stats = response.data;
            } catch (error) {
                if (!error.isAbort) {
                    this.errors.stats = true;
                }
            } finally {
                this.loading.stats = false;
            }
        },

        get revenueSummary() {
            const months = this.stats?.finance?.revenue_by_month ?? [];

            return `Grafik pendapatan: ${months.map((month) => `${month.label} ${rupiah(month.total)}`).join(', ')}`;
        },

        async drawRevenue(canvas) {
            const months = this.stats?.finance?.revenue_by_month;

            if (!canvas || !months) {
                return;
            }

            try {
                await barChart(canvas, {
                    labels: months.map((month) => month.label),
                    values: months.map((month) => month.total),
                    label: 'Pendapatan',
                    formatValue: (value) => rupiahShort(value),
                });
            } finally {
                this.chartReady = true;
            }
        },
    }));
}
