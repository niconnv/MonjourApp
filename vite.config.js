import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        // Plugin Vue untuk kompilasi file .vue (Single File Component)
        vue({
            template: {
                transformAssetUrls: {
                    // Agar asset URL bisa diproses oleh Laravel Vite plugin
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    resolve: {
        alias: {
            // Alias @ agar import lebih bersih
            // Contoh: import Sidebar from '@/components/layout/Sidebar.vue'
            // Tanpa alias: import Sidebar from '../../../components/layout/Sidebar.vue'
            '@': '/resources/js',
        },
    },
});
