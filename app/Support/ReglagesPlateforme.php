<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Reglages de la plateforme (table `settings`, couple cle/valeur).
 *
 * Centralise les cles manipulees par le super administrateur afin que le
 * backend, le frontend et la documentation parlent des memes reglages.
 *
 * La table `settings` ne demande aucune migration : un nouveau reglage est
 * simplement une nouvelle ligne `key` / `value`.
 */
class ReglagesPlateforme
{
    /** Taux de commission preleve sur chaque paiement, en pourcentage. */
    public const CLE_COMMISSION = 'commission_plateforme';

    /** Numero Orange Money de la plateforme (compte collecteur). */
    public const CLE_NUMERO_ORANGE_MONEY = 'numero_orange_money';

    /** Numero MTN Mobile Money de la plateforme (compte collecteur). */
    public const CLE_NUMERO_MTN_MOMO = 'numero_mtn_momo';

    /** Adresse e-mail de contact de l'administration (notifications). */
    public const CLE_EMAIL_ADMINISTRATION = 'email_administration';

    /**
     * Taux de commission applique aux paiements (en pourcentage).
     */
    public static function commission(): float
    {
        return Setting::numericFor(self::CLE_COMMISSION, 5.0);
    }

    /**
     * Numero Orange Money du collecteur de la plateforme.
     */
    public static function numeroOrangeMoney(): ?string
    {
        return self::texte(self::CLE_NUMERO_ORANGE_MONEY);
    }

    /**
     * Numero MTN MoMo du collecteur de la plateforme.
     */
    public static function numeroMtnMomo(): ?string
    {
        return self::texte(self::CLE_NUMERO_MTN_MOMO);
    }

    /**
     * Adresse e-mail de contact de l'administration.
     */
    public static function emailAdministration(): ?string
    {
        return self::texte(self::CLE_EMAIL_ADMINISTRATION);
    }

    /**
     * Tous les reglages de la plateforme, prets a etre affiches.
     *
     * @return array<string, mixed>
     */
    public static function tous(): array
    {
        return [
            'commission' => self::commission(),
            'numero_orange_money' => self::numeroOrangeMoney(),
            'numero_mtn_momo' => self::numeroMtnMomo(),
            'email_administration' => self::emailAdministration(),
        ];
    }

    /**
     * Enregistre un reglage texte (valeur vide acceptee).
     *
     * Aucune ligne n'est supprimee : la table `settings` conserve l'historique
     * des reglages, la valeur vide signifiant simplement « non renseigne ».
     */
    public static function enregistrerTexte(string $cle, ?string $valeur): void
    {
        Setting::query()->updateOrCreate(
            ['key' => $cle],
            ['value' => trim((string) $valeur)],
        );
    }

    /**
     * Normalise un numero Mobile Money : seuls les chiffres et le « + » de
     * tete sont conserves (« 6 50 12 34 56 » devient « 650123456 »).
     */
    public static function normaliserNumero(?string $numero): string
    {
        $numero = trim((string) $numero);
        $prefixe = str_starts_with($numero, '+') ? '+' : '';
        $chiffres = preg_replace('/\D+/', '', $numero);

        return $prefixe.$chiffres;
    }

    /**
     * Lit un reglage texte non vide.
     */
    private static function texte(string $cle): ?string
    {
        $valeur = Setting::valueFor($cle);

        if (! is_string($valeur)) {
            return null;
        }

        $valeur = trim($valeur);

        return $valeur === '' ? null : $valeur;
    }
}
