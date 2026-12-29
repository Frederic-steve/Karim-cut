<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmailVerificationPromptController extends Controller
{
    /**
     * Display the email verification prompt.
     */
    public function __invoke(Request $request): RedirectResponse|Response
    {
        return $request->user()->hasVerifiedEmail()
                    ? redirect()->intended(route('dashboard', absolute: false))
                    : Inertia::render('Auth/VerifyEmail', [
                        'status' => session('status'),
                        'email' => $request->user()->email,
                        'expireMinutes' => (int) config('auth.verification.expire', 60),
                        // En developpement seulement : signale que les e-mails ne
                        // partent pas (ecrits dans le journal). Aucun reglage
                        // secret n'est transmis.
                        'mailerSansEnvoi' => app()->isLocal() && in_array(config('mail.default'), ['log', 'array'], true)
                            ? config('mail.default')
                            : null,
                    ]);
    }
}
