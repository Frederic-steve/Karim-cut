<?php

namespace App\Support\MobileMoney;

use App\Contracts\PasserelleMobileMoney;

/**
 * Point d'entree du paiement automatique.
 *
 * Le paiement automatique n'est propose que si le reglage est actif ET
 * qu'une passerelle est declaree pour le fournisseur choisi : sans compte
 * marchand, l'application garde le parcours manuel.
 */
final class MobileMoney
{
    public static function disponible(): bool
    {
        return self::classe() !== null;
    }

    public static function passerelle(): PasserelleMobileMoney
    {
        $classe = self::classe();

        abort_if($classe === null, 404);

        return app($classe);
    }

    /**
     * Masque un numero : seuls les deux derniers chiffres restent lisibles.
     */
    public static function masquer(string $numero): string
    {
        $chiffres = preg_replace('/\D/', '', $numero) ?? '';

        return str_repeat('•', max(0, strlen($chiffres) - 2)).substr($chiffres, -2);
    }

    /**
     * Numero camerounais normalise au format 2376XXXXXXXX, ou null.
     */
    public static function normaliser(string $numero): ?string
    {
        $chiffres = preg_replace('/\D/', '', $numero) ?? '';

        if (strlen($chiffres) === 9) {
            $chiffres = '237'.$chiffres;
        }

        return preg_match('/^2376\d{8}$/', $chiffres) === 1 ? $chiffres : null;
    }

    private static function classe(): ?string
    {
        if (! config('mobile_money.actif')) {
            return null;
        }

        $classe = config('mobile_money.passerelles.'.config('mobile_money.fournisseur'));

        return is_string($classe) && is_subclass_of($classe, PasserelleMobileMoney::class) ? $classe : null;
    }
}
