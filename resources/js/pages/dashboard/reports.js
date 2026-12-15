import { api } from '../../lib/api';
import { barChart } from '../../lib/charts';
import { rupiah, rupiahShort } from '../../lib/format';

/**
 * Reports page (data-page="dashboard/reports"): GET /api/v1/dashboard/reports?year=YYYY.
 * The year is kept in the URL (?tahun=2026) so a printed/shared link opens the same report.
 */
export default function init(Alpine) {
    Alpine.data('dashboardReports', ({ year }) => ({
        year: Number(new URLSearchParams(window.location.search).get('tahun')) || year,
        years: [year],
        report: null,
        loading: true,
        error: false,
        request: null,

        init() {
            this.load();
        },

        async load() {
            this.request?.abort();
            this.request = new AbortController();
            this.loading = true;
            this.error = false;

            const url = new URL(window.location.href);
            url.searchParams.set('tahun', this.year);
            window.history.replaceState({}, '', url);

            try {
                const response = await api.get('dashboard/reports', { year: this.year }, { silent: true, signal: this.request.signal });
                this.report = response.data;
                this.years = response.data.available_years.includes(this.year)
                    ? response.data.available_years
                    : [...response.data.available_years, this.year].sort((a, b) => b - a);
            } catch (error) {
                if (error.isAbort) {
                    return;
                }

                if (error.isValidation) {
                    this.year = this.years[0];
                }

                this.error = true;
            }

            this.loading = false;
        },

        canShiftYear(direction) {
            const target = this.year + direction;

            return !this.loading && target >= Math.min(...this.years) && target <= Math.max(...this.years);
        },

        shiftYear(direction) {
            if (this.canShiftYear(direction)) {
                this.year += direction;
                this.load();
            }
        },

        get summarySentence() {
            const totals = this.report?.totals;

            if (!totals) {
                return '';
            }

            return totals.count
                ? `${this.report.year}: ${totals.count} ternak terjual, uang masuk ${rupiah(totals.total)}.`
                : `${this.report.year}: belum ada ternak yang terjual.`;
        },

        sum(field) {
            return (this.report?.sales_by_month ?? []).reduce((total, month) => total + month[field], 0);
        },

        get chartSummary() {
            return `Grafik uang masuk per bulan: ${(this.report?.sales_by_month ?? [])
                .map((month) => `${month.label} ${rupiah(month.total)}`)
                .join(', ')}`;
        },

        get complianceAdvice() {
            const percent = this.report?.health?.compliance_percent ?? 0;

            if (percent >= 90) {
                return 'Bagus sekali, jadwal hampir selalu dikerjakan.';
            }

            if (percent >= 70) {
                return 'Cukup baik. Usahakan jadwal tidak terlewat.';
            }

            return 'Banyak jadwal yang belum dikerjakan. Cek menu Kesehatan & Jadwal.';
        },

        async drawChart(canvas) {
            if (!canvas || !this.report) {
                return;
            }

            await barChart(canvas, {
                labels: this.report.sales_by_month.map((month) => month.label.slice(0, 3)),
                values: this.report.sales_by_month.map((month) => month.total),
                label: 'Uang masuk',
                formatValue: (value) => rupiahShort(value),
            });
        },
    }));
}
