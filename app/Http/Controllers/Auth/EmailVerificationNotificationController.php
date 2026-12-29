<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Libelle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        // On n'annonce un envoi que s'il a vraiment eu lieu.
        if (! $request->user()->envoyerEmailVerification()) {
            return back()->withErrors(['email' => Libelle::message(
                'email_verification_echec',
                [],
                'L’e-mail de vérification n’a pas pu être envoyé. Réessayez dans quelques minutes.'
            )]);
        }

        return back()->with('status', 'verification-link-sent');
    }
}
