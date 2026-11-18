<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\SecurityHeaders;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            EnsureAccountIsActive::class,
            SecurityHeaders::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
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
