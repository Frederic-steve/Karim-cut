<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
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
 * développement Vite (`localhost:5173`) et l'évaluation de scripts.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=(), payment=()');
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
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
            $scriptSrc .= " 'unsafe-inline' 'unsafe-eval' http://localhost:5173";
            $connectSrc .= ' ws://localhost:5173 http://localhost:5173';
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
            'script-src '.$scriptSrc,
            'connect-src '.$connectSrc,
        ];

        return implode('; ', $directives);
    }
}
