import { fileURLToPath } from 'node:url';
import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import babel from '@rolldown/plugin-babel';
import tailwindcss from '@tailwindcss/vite';
import react, { reactCompilerPreset } from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

export default defineConfig({
    resolve: {
        // TicketFox Cloud (privé pakket, map cloud/): alleen in die build aanwezig
        alias: {
            '@cloud': fileURLToPath(
                new URL('./cloud/resources/js', import.meta.url),
            ),
        },
    },
    plugins: lazyPlugins(() => [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        inertia(),
        react(),
        babel({
            presets: [reactCompilerPreset()],
        }),
        tailwindcss(),
        wayfinder({
            formVariants: true,
            // Geen lokale PHP: genereer via de Docker-container (productie-build: WAYFINDER_COMMAND)
            command:
                process.env.WAYFINDER_COMMAND ??
                'docker compose exec -T app php artisan wayfinder:generate',
        }),
    ]),
    server: {
        // Pagina's draaien op *.ticketfox.localhost:8080, Vite levert assets vanaf localhost:5173.
        // Met TF_LAN_IP (bv. 172.26.67.153) luistert Vite op het netwerk, zodat een collega via *.nip.io:8095 kan meekijken.
        ...(process.env.TF_LAN_IP
            ? {
                  host: '0.0.0.0',
                  origin: `http://${process.env.TF_LAN_IP}:5173`,
                  hmr: { host: process.env.TF_LAN_IP },
              }
            : {}),
        cors: {
            origin: /^https?:\/\/([a-z0-9-]+\.)*((ticketfox\.)?localhost|[0-9-]+\.nip\.io)(:\d+)?$/,
        },
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/vendor/**',
            ],
        },
    },
    lint: {
        ignorePatterns: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'tailwind.config.js',
            'resources/js/actions/**',
            'resources/js/components/ui/*',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
        ],
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: [
            '.github/**',
            'composer.json',
            'resources/js/components/ui/*',
            'resources/views/mail/*',
        ],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'resources/css/app.css',
        },
    },
});
