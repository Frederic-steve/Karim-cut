<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code ?? 500 }} — KARIM CUT</title>
    <style>
        :root { color-scheme: light; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fbfaf7;
            color: #241d19;
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
            padding: 2rem;
        }
        main { max-width: 32rem; text-align: center; }
        p.code {
            font-size: 3.5rem;
            font-weight: 900;
            letter-spacing: -0.03em;
            margin: 0 0 0.5rem;
            color: #9f1239;
        }
        h1 { font-size: 1.25rem; margin: 0 0 0.75rem; }
        p.message { color: #57534e; line-height: 1.6; margin: 0 0 1.75rem; }
        a {
            display: inline-block;
            background: #241d19;
            color: #fff;
            text-decoration: none;
            font-weight: 700;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
        }
        a:hover { background: #44403c; }
    </style>
</head>
<body>
    <main>
        <p class="code">{{ $code ?? 500 }}</p>
        <h1>Une erreur est survenue</h1>
        <p class="message">{{ $message ?? 'Réessayez dans un instant.' }}</p>
        <a href="{{ url('/') }}">Retour à l’accueil</a>
    </main>
</body>
</html>
