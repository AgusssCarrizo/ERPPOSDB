import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
                // Tienda online: títulos en Playfair (con itálica) y textos en Plus Jakarta Sans.
                bunny('Playfair Display', {
                    weights: [400, 700],
                    styles: ['normal', 'italic'],
                }),
                bunny('Plus Jakarta Sans', {
                    weights: [400, 500, 600, 700],
                }),
            ],
        }),
        tailwindcss(),
    ],
    // Las PC con Windows 7 se quedaron en Chrome 109: sin esto, los colores de Tailwind (oklch) no se ven.
    build: {
        target: 'chrome109',
        cssTarget: 'chrome109',
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
