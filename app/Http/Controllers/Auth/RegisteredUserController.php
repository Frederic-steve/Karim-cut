<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PrestataireProfile;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'account_type' => ['required', Rule::in(['client', 'prestataire'])],
            'type_professionnel' => ['nullable', Rule::requiredIf($request->input('account_type') === 'prestataire'), Rule::in(['coiffeur', 'coiffeuse', 'barbier', 'salon_beaute'])],
            'accepte_domicile' => ['nullable', 'boolean'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($request): User {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'role' => $request->input('account_type'),
                'password' => Hash::make($request->password),
            ]);

            if ($user->role === 'prestataire') {
                PrestataireProfile::create([
                    'user_id' => $user->id,
                    'nom_salon' => $user->name,
                    'type_professionnel' => $request->input('type_professionnel'),
                    'accepte_domicile' => $request->boolean('accepte_domicile'),
                ]);
            }

            return $user;
        });

        event(new Registered($user));

        return redirect()->route('login')->with('status', 'Compte créé avec succès. Connectez-vous pour accéder à votre espace.');
    }
}
