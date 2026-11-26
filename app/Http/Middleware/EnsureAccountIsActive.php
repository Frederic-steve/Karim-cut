<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Support\Header;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    /**
     * Bloque les comptes suspendus par le Super Admin.
     *
     * La colonne `actif` fait partie du schema (migration
     * `add_account_status_to_users_table`) : le contrôle ne suppose plus
     * l'existence de la colonne, ce qui évitait une introspection MySQL à
     * chaque requête HTTP.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && $request->user()->actif === false) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $redirection = redirect()->route('login')->withErrors([
                'email' => 'Ce compte est suspendu. Contactez l’équipe KARIM CUT.',
            ]);

            // Réponse Inertia « location visit » : rechargement complet de la
            // page, pour que la page quittée (qui contenait encore le compte)
            // ne puisse pas être restaurée depuis l'historique du navigateur.
            if ($request->header(Header::INERTIA)) {
                return Inertia::location($redirection);
            }

            return $redirection;
        }

        return $next($request);
    }
}
