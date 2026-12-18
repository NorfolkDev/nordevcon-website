import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { google } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            // Images referenced from Blade via Vite::asset().
            assets: ['resources/img/**'],
            // Self-hosted at build time, served from /build, so no runtime call to Google.
            fonts: [
                google('Montserrat', {
                    weights: ['100..900'],
                    styles: ['normal', 'italic'],
                }),
                google('Roboto Condensed', {
                    weights: ['100..900'],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        // Defaults suit running Vite on the host; the dev container sets these so the
        // server binds the wildcard address while the hot file still points the
        // browser at the port published on the host.
        host: process.env.VITE_HOST ?? 'localhost',
        port: Number(process.env.VITE_PORT ?? 5173),
        hmr: {
            host: process.env.VITE_HMR_HOST ?? 'localhost',
        },
        watch: {
            // Bind-mount filesystem events do not propagate reliably.
            usePolling: process.env.VITE_USE_POLLING === 'true',
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
