// Module: Shared | Owner: whole team | Vite build: Bootstrap SCSS theme + app JS
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/scss/app.scss', 'resources/js/app.js', 'resources/js/reports.js'], // reports.js = Chart.js for 4.11 only
            refresh: true,
        }),
    ],
    // Bootstrap 5.3's SCSS still uses old Sass syntax; hide those warnings so real errors stand out.
    css: {
        preprocessorOptions: {
            scss: {
                quietDeps: true,
                silenceDeprecations: ['import', 'global-builtin', 'color-functions', 'if-function'],
            },
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
