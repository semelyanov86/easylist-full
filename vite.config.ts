import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/app.ts'],
            ssr: 'resources/js/ssr.ts',
            refresh: true,
        }),
        tailwindcss(),
        wayfinder({
            formVariants: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    server: {
        watch: {
            // Служебные каталоги AI-агентов и IDE не должны перезапускать HMR
            ignored: [
                '**/.claude/**',
                '**/.junie/**',
                '**/.idea/**',
                '**/vendor/**',
            ],
        },
    },
    resolve: {
        alias: {
            '@': '/resources/js',
            '@app': '/resources/js/app',
            '@pages': '/resources/js/pages',
            '@widgets': '/resources/js/widgets',
            '@features': '/resources/js/features',
            '@entities': '/resources/js/entities',
            '@shared': '/resources/js/shared',
        },
    },
});
