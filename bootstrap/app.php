<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\VerifierEnvoiMultipart;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * L'environnement du fichier `.env` est charge dans `$_ENV` et `$_SERVER`
 * uniquement, jamais dans l'environnement du processus.
 *
 * Sous Apache en mode `mpm_winnt` (XAMPP sous Windows), les threads
 * partagent l'environnement du processus : `putenv()` reecrit le bloc
 * d'environnement a chaque requete pendant que les autres threads le
 * recopient dans `$_SERVER`. La recopie peut alors lire une variable
 * tronquee (par exemple une `APP_KEY` vide). Comme phpdotenv n'ecrit pas
 * par-dessus une variable deja definie, la valeur tronquee est conservee
 * et l'application echoue avec « No application encryption key has been
 * specified » (HTTP 500 aleatoire). Desactiver `putenv` supprime cette
 * course : les valeurs restent propres a la requete.
 */
Env::disablePutenv();

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        channels: __DIR__.'/../routes/channels.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);

        // Garde-fou global : un multipart transporte par une methode autre
        // que POST arrive vide au serveur (contrainte PHP). Il est refuse
        // explicitement plutot que de produire une erreur de validation
        // trompeuse.
        $middleware->append(VerifierEnvoiMultipart::class);

        // La confirmation Mobile Money vient du serveur du fournisseur, sans
        // jeton CSRF : elle est authentifiee par sa signature.
        $middleware->validateCsrfTokens(except: ['paiements/mobile-money/notification']);

        // Signalisation WebRTC : une description SDP doit garder son retour a la
        // ligne final, que TrimStrings retirerait (l'appel echouerait).
        $middleware->trimStrings(except: ['donnees.sdp', 'donnees.candidate']);

        $middleware->web(append: [
            SetLocale::class,
            HandleInertiaRequests::class,
            EnsureAccountIsActive::class,
            SecurityHeaders::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // En production, aucune trace d'exception n'est exposée au visiteur :
        // la page d'erreur renvoie un message générique, le détail complet
        // est conservé dans les journaux.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (app()->environment('local')) {
                return null;
            }

            // Les exceptions que Laravel sait déjà rendre (403, 404, 422,
            // 401...) gardent leur traitement d'origine.
            if ($e instanceof HttpExceptionInterface
                || $e instanceof ValidationException
                || $e instanceof AuthenticationException
                || $e instanceof AuthorizationException
                || method_exists($e, 'render')) {
                return null;
            }

            Log::error('Erreur non gérée', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'url' => $request->fullUrl(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Une erreur interne est survenue. Réessayez dans un instant.',
                ], 500);
            }

            return response()->view('errors.generic', [
                'code' => 500,
                'message' => 'Une erreur interne est survenue. Réessayez dans un instant.',
            ], 500);
        });
    })->create();
