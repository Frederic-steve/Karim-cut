<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Changement de langue de l'interface.
 *
 * La langue est memorisee dans un cookie chiffre : elle s'applique
 * immediatement a la page affichee, puis a toutes les pages suivantes, y
 * compris pour un visiteur non connecte et apres fermeture du navigateur.
 * Seules les langues declarees dans `config('app.locales')` sont acceptees.
 */
class LocaleController extends Controller
{
    /**
     * Applique la langue demandee et revient a la page d'origine.
     */
    public function update(Request $request): RedirectResponse
    {
        $available = array_keys((array) config('app.locales', ['fr', 'en']));

        $validated = $request->validate([
            'locale' => ['required', 'string', 'in:'.implode(',', $available)],
            'redirect_to' => ['nullable', 'string'],
        ]);

        $locale = $validated['locale'];

        // Le cookie est chiffre par le middleware `EncryptCookies` de la
        // groupe `web` : la valeur relue par `SetLocale` est dechiffree.
        $cookie = cookie()->forever(SetLocale::COOKIE, $locale);

        // Retour a la page precedente : on ne redirige que vers un chemin
        // interne, jamais vers une adresse externe.
        $target = $validated['redirect_to'] ?? null;

        if (! is_string($target) || $target === '') {
            $target = url()->previous();
        }

        // Seuls les chemins internes sont acceptes : « / » est autorise,
        // « //evil.test » (URL protocol-relative) ne l'est pas.
        if (! str_starts_with($target, '/') || str_starts_with($target, '//')) {
            $target = url('/');
        }

        return redirect()->to($target)->withCookie($cookie);
    }
}
