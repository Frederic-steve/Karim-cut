<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts : Inter (interface) + Fraunces (titres) -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&family=fraunces:opsz,wght@9..144,400;9..144,500;9..144,600;9..144,700&display=swap" rel="stylesheet" />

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
