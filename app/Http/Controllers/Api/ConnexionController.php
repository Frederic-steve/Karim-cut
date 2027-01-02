<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Connexion de l'application Android : jeton Laravel Sanctum.
 *
 * Memes regles que le site : compte actif et adresse e-mail verifiee.
 */
class ConnexionController extends Controller
{
    public function connexion(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'appareil' => ['required', 'string', 'max:120'],
        ]);

        $user = User::query()->where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if (isset($user->actif) && ! $user->actif) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if (! $user->hasVerifiedEmail()) {
            return response()->json(['message' => __('ui.api.email_non_verifie')], 403);
        }

        return response()->json([
            'jeton' => $user->createToken($validated['appareil'])->plainTextToken,
            'utilisateur' => [
                'id' => $user->id,
                'nom' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    public function deconnexion(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['deconnecte' => true]);
    }

    public function moi(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(['id' => $user->id, 'nom' => $user->name, 'email' => $user->email, 'role' => $user->role]);
    }
}
