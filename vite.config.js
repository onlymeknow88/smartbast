import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import collectModuleAssetsPaths from './vite-module-loader.js';

const paths = await collectModuleAssetsPaths(['resources/js/app.jsx'], 'Modules');

export default defineConfig({
    plugins: [
        laravel({
            input: paths,
            refresh: true,
        }),
        react(),
    ],
    build: {
        rollupOptions: {},
        chunkSizeWarningLimit: 3000,
        target: 'esnext',
        minify: 'esbuild',
    },
    optimizeDeps: {
        include: ['react', 'react-dom', '@inertiajs/react']
    },
    server: {
        hmr: {
            host: 'localhost',
        },
    },
});
