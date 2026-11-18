<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $userRole = Auth::user()->role ?? null;

        // Fail-closed : un compte sans role, ou avec un role inconnu, est
        // refuse. Aucun repli silencieux sur « client ».
        if (! is_string($userRole) || ! in_array($userRole, User::ROLES, true)) {
            abort(403, 'Compte sans rôle valide.');
        }

        if (empty($roles) || ! in_array($userRole, $roles, true)) {
            abort(403, 'Accès interdit pour ce rôle.');
        }

        return $next($request);
    }
}
