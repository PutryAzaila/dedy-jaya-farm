/**
 * Lazy Chart.js loader. Chart.js (tree-shaken) lives in its own "chart" chunk and is only
 * fetched when a page calls loadChart()/lineChart()/barChart().
 *
 * @example
 *   import { lineChart } from '../lib/charts';
 *   await lineChart(canvas, { labels: ['1 Des', '8 Des'], values: [310, 318], label: 'Bobot', unit: 'kg' });
 */
let chartPromise = null;

export function loadChart() {
    chartPromise ??= import('./chart-setup.js').then((module) => module.Chart);

    return chartPromise;
}

const reducedMotion = () => window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

/**
 * @param {HTMLCanvasElement} canvas
 * @param {{labels: string[], values: number[], label?: string, unit?: string, formatValue?: (v:number)=>string}} options
 */
export async function lineChart(canvas, { labels, values, label = '', unit = '', formatValue = null }) {
    const Chart = await loadChart();
    const format = formatValue ?? ((value) => `${new Intl.NumberFormat('id-ID').format(value)}${unit ? ` ${unit}` : ''}`);

    Chart.getChart(canvas)?.destroy();

    return new Chart(canvas, {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label,
                    data: values,
                    borderColor: '#21462f',
                    backgroundColor: 'rgba(33, 70, 47, 0.12)',
                    pointBackgroundColor: '#e7a54a',
                    pointBorderColor: '#21462f',
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    borderWidth: 3,
                    fill: true,
                    tension: 0.3,
                },
            ],
        },
        options: {
            animation: reducedMotion() ? false : { duration: 700 },
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: (context) => format(context.parsed.y) } },
            },
            scales: {
                y: { ticks: { callback: (value) => format(value) }, grid: { color: 'rgba(33,70,47,0.08)' } },
                x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true, autoSkipPadding: 12 } },
            },
        },
    });
}

/**
 * @param {HTMLCanvasElement} canvas
 * @param {{labels: string[], values: number[], label?: string, formatValue?: (v:number)=>string}} options
 */
export async function barChart(canvas, { labels, values, label = '', formatValue = (value) => String(value) }) {
    const Chart = await loadChart();

    Chart.getChart(canvas)?.destroy();

    return new Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [{ label, data: values, backgroundColor: '#2f6447', hoverBackgroundColor: '#e7a54a', borderRadius: 8 }],
        },
        options: {
            animation: reducedMotion() ? false : { duration: 700 },
            maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: (context) => formatValue(context.parsed.y) } } },
            scales: {
                y: { beginAtZero: true, ticks: { callback: (value) => formatValue(value) }, grid: { color: 'rgba(33,70,47,0.08)' } },
                x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true, autoSkipPadding: 12 } },
            },
        },
    });
}
