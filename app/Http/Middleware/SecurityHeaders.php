<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

/**
 * En-têtes de sécurité HTTP.
 *
 * Appliqué à toutes les réponses web :
 * - `Content-Security-Policy` : autorise uniquement les ressources de
 *   l'application (polices Bunny, images Unsplash de la page d'accueil) ;
 * - `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` et
 *   `Permissions-Policy` :empts le navigateur de sniffing de contenu, de
 *   framing et de fonctions non utilisées ;
 * - `Strict-Transport-Security` : uniquement en HTTPS.
 *
 * En local (`APP_ENV=local`), la politique est assouplie pour le serveur de
 * développement Vite et l'évaluation de scripts.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(self), camera=(), payment=()');
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if ($request->user()) {
            // Une réponse authentifiée ne doit pas être conservée par le
            // navigateur (ni cache HTTP, ni « bfcache ») : après une
            // déconnexion, un retour arrière ne doit pas pouvoir réafficher
            // une page qui contenait le compte connecté.
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        return $response;
    }

    /**
     * Politique de sécurité du contenu.
     */
    private function contentSecurityPolicy(): string
    {
        $scriptSrc = "'self'";
        $connectSrc = "'self'";

        if (app()->environment('local')) {
            // Serveur de développement Vite : module scripts et WebSocket du
            // rechargement à chaud. (Une directive dupliquée serait ignorée
            // par le navigateur : les valeurs sont donc construites ici.)
            //
            // L'hôte réellement utilisé par Vite est lu dans `public/hot` :
            // selon la commande de lancement, le serveur écoute sur
            // `localhost`, `127.0.0.1` ou `[::1]` (IPv6). Si la CSP
            // n'autorise que `localhost`, le navigateur bloque les scripts et
            // la page s'affiche en blanc.
            $origines = $this->originesServeurDeveloppement();

            $scriptSrc .= " 'unsafe-inline' 'unsafe-eval' ".implode(' ', $origines);
            $connectSrc .= ' '.implode(' ', array_map(
                fn (string $origine) => 'ws://'.parse_url($origine, PHP_URL_HOST).':'.parse_url($origine, PHP_URL_PORT),
                $origines
            )).' '.implode(' ', $origines);
        }

        // Temps reel : uniquement le serveur Reverb configure.
        $reverb = $this->origineReverb();

        if ($reverb !== null) {
            $connectSrc .= ' '.$reverb;
        }

        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'none'",
            "form-action 'self'",
            // Les styles en ligne sont utilisés par les composants (barres de
            // progression, images de couverture).
            "style-src 'self' 'unsafe-inline' https://fonts.bunny.net",
            "font-src 'self' https://fonts.bunny.net data:",
            "img-src 'self' data: blob: https://images.unsplash.com",
            // Apercu des photos, videos et vocaux avant envoi.
            "media-src 'self' blob:",
            'script-src '.$scriptSrc,
            'connect-src '.$connectSrc,
        ];

        return implode('; ', $directives);
    }

    /**
     * Origine WebSocket du serveur Reverb (messagerie en temps reel), ou null.
     */
    private function origineReverb(): ?string
    {
        if (config('broadcasting.default') !== 'reverb') {
            return null;
        }

        $options = config('broadcasting.connections.reverb.options', []);
        $hote = $options['host'] ?? null;

        if (! $hote) {
            return null;
        }

        $securise = ($options['scheme'] ?? 'https') === 'https';
        $port = $options['port'] ?? ($securise ? 443 : 80);

        return ($securise ? 'wss://' : 'ws://').$hote.':'.$port;
    }

    /**
     * Origines autorisées pour le serveur de développement Vite.
     *
     * L'hôte effectif est déduit du fichier `public/hot` (écrit par Vite au
     * démarrage) ; les variantes usuelles sont ajoutées pour que le
     * rechargement fonctionne quel que soit le nom d'hôte choisi.
     *
     * ⚠️ Les navigateurs **rejettent** une adresse IPv6 littérale
     * (`http://[::1]:5173`) comme source de CSP : elle est ignorée, et les
     * scripts du serveur de développement se retrouvent bloqués (page
     * blanche). Vite est donc configuré pour écouter sur `127.0.0.1`
     * (`vite.config.js`), et une origine non conforme est écartée ici.
     *
     * @return list<string>
     */
    private function originesServeurDeveloppement(): array
    {
        $origines = [
            'http://localhost:5173',
            'http://127.0.0.1:5173',
        ];

        $hot = public_path('hot');

        if (is_file($hot)) {
            $contenu = trim((string) File::get($hot));
            $hote = parse_url($contenu, PHP_URL_HOST);

            if ($contenu !== ''
                && in_array(parse_url($contenu, PHP_URL_SCHEME), ['http', 'https'], true)
                && is_string($hote)
                && ! str_contains($hote, '[')) {
                $origines[] = rtrim($contenu, '/');
            }
        }

        return array_values(array_unique($origines));
    }
}
