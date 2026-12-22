<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <meta name="description" content="{{ __('ui.app.meta_description') }}">
        <meta name="theme-color" media="(prefers-color-scheme: light)" content="#F7F7F5">
        <meta name="theme-color" media="(prefers-color-scheme: dark)" content="#0C0D10">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">

        <!-- Polices hebergees localement : Inter (interface), Fraunces (titres) -->
        <link rel="preload" href="/fonts/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="/fonts/fraunces-latin.woff2" as="font" type="font/woff2" crossorigin>

        <!--
            Theme clair / sombre / systeme : la classe `dark` est posee sur <html>
            avant le premier rendu, ce qui evite tout clignotement blanc au
            chargement. La preference memorisee est l'une des trois valeurs
            `light`, `dark`, `system` ; en `system`, la preference du systeme
            d'exploitation est suivie. La meme valeur est reprise par
            resources/js/utils/theme.js.
        -->
        <script>
            (function () {
                try {
                    var stored = window.localStorage.getItem('kc-theme');
                    var preference = (stored === 'dark' || stored === 'light' || stored === 'system')
                        ? stored
                        : 'system';

                    var theme = (preference === 'system')
                        ? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
                        : preference;

                    if (theme === 'dark') {
                        document.documentElement.classList.add('dark');
                        document.documentElement.style.colorScheme = 'dark';
                    }
                } catch (error) {
                    // Stockage indisponible : on garde le theme clair par defaut.
                }
            })();
        </script>

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
