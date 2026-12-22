{{--
    Page d'erreur autonome (403, 404, 419, 429, 500, 503).

    Elle ne depend ni de Vite ni d'Inertia : elle doit s'afficher meme si la
    compilation ou l'application est en panne. Les couleurs reprennent les
    jetons Ivory / Obsidian de resources/css/app.css.
--}}
@php
    $statut = (int) ($code ?? 500);
    $cle = in_array($statut, [403, 404, 419, 429, 503], true) ? $statut : 500;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __("ui.errors.$cle.title") }} — KARIM CUT</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <script>
        try {
            var p = localStorage.getItem('kc-theme');
            if (p === 'dark' || (p !== 'light' && matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.className = 'dark';
            }
        } catch (e) {}
    </script>
    <style>
        @font-face { font-family: Inter; font-weight: 100 900; font-display: swap; src: url('/fonts/inter-latin.woff2') format('woff2'); }
        @font-face { font-family: Fraunces; font-weight: 100 900; font-display: swap; src: url('/fonts/fraunces-latin.woff2') format('woff2'); }
        :root { --bg: #F7F7F5; --text: #171717; --muted: #525866; --line: #D3D6DC; --gold: #B88A44; --gold-hover: #A97C38; --on-gold: #171717; --focus: #8F6728; color-scheme: light; }
        .dark { --bg: #0C0D10; --text: #F5F5F5; --muted: #A9AFBA; --line: #30343C; --gold: #D6B477; --gold-hover: #E0C28C; --on-gold: #14110B; --focus: #D6B477; color-scheme: dark; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; flex-direction: column; background: var(--bg); color: var(--text); font: 400 1rem/1.6 Inter, system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
        header { padding: 1rem 1.5rem; }
        header a { display: inline-flex; align-items: center; gap: .625rem; color: inherit; font-weight: 600; text-decoration: none; border-radius: .5rem; }
        main { flex: 1; display: flex; align-items: center; width: 100%; max-width: 44rem; margin: 0 auto; padding: 2rem 1.5rem 5rem; }
        .code { margin: 0; font: 500 clamp(4.5rem, 18vw, 8.5rem)/.9 Fraunces, Georgia, serif; letter-spacing: -.03em; }
        .peigne { height: 14px; margin: 1.5rem 0; color: var(--gold); background: repeating-linear-gradient(90deg, currentColor 0 1px, transparent 1px 40px) top / 100% 100% no-repeat, repeating-linear-gradient(90deg, currentColor 0 1px, transparent 1px 8px) top / 100% 55% no-repeat; }
        h1 { margin: 0; font-size: 1.5rem; font-weight: 600; line-height: 1.3; }
        .message { margin: .5rem 0 1.75rem; max-width: 34rem; color: var(--muted); }
        .actions { display: flex; flex-wrap: wrap; gap: .5rem; }
        .bouton { display: inline-flex; align-items: center; min-height: 2.75rem; padding: .5rem 1.25rem; border: 1px solid transparent; border-radius: .5rem; background: var(--gold); color: var(--on-gold); font-size: .875rem; font-weight: 600; text-decoration: none; }
        .bouton:hover { background: var(--gold-hover); }
        .second { background: transparent; border-color: var(--line); color: var(--text); }
        .second:hover { background: transparent; border-color: var(--muted); }
        a:focus-visible { outline: 2px solid var(--focus); outline-offset: 2px; }
    </style>
</head>
<body>
    <header>
        <a href="{{ url('/') }}">
            <svg width="32" height="32" viewBox="0 0 40 40" aria-hidden="true"><rect width="40" height="40" rx="9" fill="var(--text)"/><path d="M10 9h5v22h-5zM17.2 20.4 26.6 9h6.1L20.6 23.9z" fill="var(--bg)"/><path d="m22 24.6 3.2-4L33 31h-6.2z" fill="var(--gold)"/></svg>
            KARIM CUT
        </a>
    </header>
    <main>
        <div style="width:100%">
            <p class="code" aria-hidden="true">{{ $statut }}</p>
            <div class="peigne" aria-hidden="true"></div>
            <h1>{{ __("ui.errors.$cle.title") }}</h1>
            <p class="message">{{ __("ui.errors.$cle.message") }}</p>
            <div class="actions">
                <a class="bouton" href="{{ url('/') }}">{{ __('ui.errors.home') }}</a>
                <a class="bouton second" href="{{ url('/professionnels') }}">{{ __('ui.public.find_professional') }}</a>
            </div>
        </div>
    </main>
</body>
</html>
