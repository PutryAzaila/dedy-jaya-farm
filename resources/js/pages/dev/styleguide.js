import { lineChart } from '../../lib/charts';

/**
 * Style guide demo page (data-page="styleguide"): shows the lazy chart.
 */
export default function init(Alpine) {
    Alpine.data('styleguideChart', () => ({
        loading: true,
        async init() {
            await lineChart(this.$refs.canvas, {
                labels: ['1 Agu', '1 Sep', '1 Okt', '1 Nov', '1 Des'],
                values: [298, 309, 317, 326, 338],
                label: 'Bobot',
                unit: 'kg',
            });
            this.loading = false;
        },
    }));
}
