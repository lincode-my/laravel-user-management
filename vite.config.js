import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import { bunny } from 'laravel-vite-plugin/fonts';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Inter', { weights: [400, 500, 600, 700], optimizedFallbacks: false }),
                bunny('Roboto', { weights: [400, 500, 700], optimizedFallbacks: false }),
                bunny('Open Sans', { weights: [400, 600, 700], optimizedFallbacks: false }),
                bunny('Nunito', { weights: [400, 600, 700], optimizedFallbacks: false }),
            ],
        }),
        vue(),
    ],
    server: {
        host: '127.0.0.1',
        port: 5173,
        strictPort: true,
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
