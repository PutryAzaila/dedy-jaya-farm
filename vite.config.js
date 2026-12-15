import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            /**
             * app.js      → public site (Alpine core + shared components).
             * dashboard.js → admin shell (core + dashboard-only components, PWA/SW).
             * Pages load their own module lazily via <body data-page="...">.
             */
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/dashboard.js'],
            refresh: true,
            fonts: [
                bunny('Plus Jakarta Sans', {
                    alias: 'jakarta',
                    weights: [400, 500, 600, 700, 800],
                    preload: [{ weight: 400 }, { weight: 700 }],
                    fallbacks: ['ui-sans-serif', 'system-ui', 'sans-serif'],
                }),
            ],
        }),
        tailwindcss(),
    ],
    build: {
        rolldownOptions: {
            output: {
                codeSplitting: {
                    groups: [
                        { name: 'chart', test: /node_modules[\\/](chart\.js|@kurkle)/, priority: 20 },
                        { name: 'alpine', test: /node_modules[\\/](alpinejs|@alpinejs)/, priority: 10 },
                    ],
                },
            },
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
