import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    css: {
        postcss: { plugins: [] },
    },
    plugins: [
        laravel({
            input: [
                'resources/css/frontend.css',
                'resources/css/home.css',
                'resources/css/services.css',
                'resources/js/frontend.js',
                'resources/js/home.js',
                'resources/css/backend.css',
            ],
            refresh: true,
        }),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
