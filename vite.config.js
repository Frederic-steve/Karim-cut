import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        laravel({
            input: 'resources/js/app.js',
            refresh: true,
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
        // Le serveur de développement doit écouter sur une adresse IPv4 ou un
        // nom d'hôte : la CSP de l'application ne peut pas whitelister une
        // adresse IPv6 littérale (`http://[::1]:5173` est rejetée par les
        // navigateurs), ce qui bloquait les scripts et affichait une page
        // blanche. `127.0.0.1` est écrit dans `public/hot` et est autorisé.
        host: '127.0.0.1',
    },
});
