<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;
use Inertia\Support\Header;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();

        if ($user && $user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($user && $user->role === 'super_admin') {
            return redirect()->route('super-admin.dashboard');
        }

        if ($user && $user->role === 'prestataire') {
            return redirect()->route('prestataire.dashboard');
        }

        if ($user && $user->role === 'employe') {
            return redirect()->route('employe.dashboard');
        }

        return redirect()->route('client.dashboard');
    }

    /**
     * Destroy an authenticated session.
     *
     * La réponse envoyée au navigateur Inertia est une « location visit »
     * (409 + `X-Inertia-Location`) : le client recharge la page en entier
     * au lieu de faire une navigation SPA.
     *
     * Sans cela, la page quittée reste mémorisée dans `window.history.state`
     * (avec les informations `auth.user`) et le bouton « Précédent » du
     * navigateur réaffiche le compte connecté, sans repasser par le
     * serveur — alors que la session a, elle, bien été invalidée.
     */
    public function destroy(Request $request): SymfonyResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        if ($request->header(Header::INERTIA)) {
            return Inertia::location('/');
        }

        return redirect('/');
    }
}
