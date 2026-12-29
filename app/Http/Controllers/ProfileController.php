<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;
use Inertia\Support\Header;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        $nouvelleAdresse = $request->user()->isDirty('email');

        if ($nouvelleAdresse) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        // La nouvelle adresse doit etre confirmee : le lien part tout de suite.
        if ($nouvelleAdresse) {
            $request->user()->envoyerEmailVerification();
        }

        return Redirect::route('profile.edit');
    }

    /**
     * Delete the user's account.
     *
     * Comme pour la déconnexion, la réponse Inertia impose un rechargement
     * complet de la page : le compte supprimé ne doit pas pouvoir être
     * restauré depuis l'historique du navigateur.
     */
    public function destroy(Request $request): SymfonyResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->header(Header::INERTIA)) {
            return Inertia::location('/');
        }

        return Redirect::to('/');
    }
}
