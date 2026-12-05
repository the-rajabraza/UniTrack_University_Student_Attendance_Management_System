import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

/**
 * UniTrack Vite Configuration (Bun + Tailwind CSS v4).
 *
 * Splits Chart.js into a dedicated entrypoint (`resources/js/charts.js`) so
 * authentication, academic CRUD, and mobile attendance-marking pages ship
 * minimal JavaScript while dashboards and reports load analytics on demand.
 */
export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/charts.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
