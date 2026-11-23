<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applique la langue choisie par l'utilisateur.
 *
 * La langue par defaut est celle de l'application (`config('app.locale')`,
 * `fr`). Un visiteur peut en choisir une autre : le choix est memorise dans
 * un cookie chiffre (`kc-locale`), ce qui le rend disponible des la premiere
 * requete, aux vues Blade comme aux reponses Inertia, et durable au-dela de
 * la session.
 *
 * La liste des langues disponibles est centralisee dans
 * `config('app.locales')` : aucune autre valeur n'est acceptee.
 */
class SetLocale
{
    /**
     * Nom du cookie qui memorise la langue choisie.
     */
    public const COOKIE = 'kc-locale';

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locales = array_keys((array) config('app.locales', ['fr', 'en']));
        $default = (string) config('app.locale', 'fr');

        $requested = $request->cookie(self::COOKIE);

        if (! is_string($requested) || ! in_array($requested, $locales, true)) {
            $requested = $default;
        }

        app()->setLocale($requested);

        return $next($request);
    }
}
