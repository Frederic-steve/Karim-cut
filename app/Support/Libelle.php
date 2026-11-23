<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Libelles metier en francais,partages par le backend et le frontend.
 *
 * Centralise les traductions des statuts, metiers et moyens de paiement
 * afin que l'interface n'affiche plus de valeur brute en base
 * (« salon_beaute », « confirmee », « mobile_money »).
 */
class Libelle
{
    /**
     * Libelle lisible d'un statut de validation de fiche professionnelle.
     */
    public static function statutValidation(?string $statut): string
    {
        return match ($statut) {
            'valide' => 'Validé',
            'refuse' => 'Refusé',
            'en_attente' => 'En attente',
            default => 'Non renseigné',
        };
    }

    /**
     * Variante de badge associee a un statut de validation.
     */
    public static function statutValidationVariant(?string $statut): string
    {
        return match ($statut) {
            'valide' => 'emerald',
            'refuse' => 'rose',
            'en_attente' => 'amber',
            default => 'stone',
        };
    }

    /**
     * Libelle lisible du metier d'un professionnel.
     */
    public static function typeProfessionnel(?string $type): string
    {
        return match ($type) {
            'coiffeur' => 'Coiffeur',
            'coiffeuse' => 'Coiffeuse',
            'barbier' => 'Barbier',
            'salon_beaute' => 'Salon de beauté',
            default => 'Professionnel',
        };
    }

    /**
     * Libelle lisible d'un statut de commande.
     */
    public static function statutCommande(?string $statut): string
    {
        return match ($statut) {
            'en_attente' => 'En attente',
            'confirmee' => 'Confirmée',
            'refusee' => 'Refusée',
            'terminee' => 'Terminée',
            'no_show' => 'Client absent',
            'annulee' => 'Annulée',
            default => 'En attente',
        };
    }

    /**
     * Variante de badge associee a un statut de commande.
     */
    public static function statutCommandeVariant(?string $statut): string
    {
        return match ($statut) {
            'en_attente' => 'amber',
            'confirmee' => 'emerald',
            'refusee' => 'rose',
            'terminee' => 'stone',
            'no_show' => 'rose',
            'annulee' => 'stone',
            default => 'stone',
        };
    }

    /**
     * Libelle lisible d'un moyen de paiement.
     */
    public static function moyenPaiement(?string $moyen): string
    {
        return match ($moyen) {
            'mobile_money' => 'Mobile Money',
            'orange_money' => 'Orange Money',
            'mtn_momo' => 'MTN MoMo',
            'cash', 'especes' => 'Espèces',
            'virement' => 'Virement bancaire',
            'carte' => 'Carte bancaire',
            default => 'Mobile Money',
        };
    }

    /**
     * Libelle lisible d'un statut de reversement.
     */
    public static function statutVirement(?string $statut): string
    {
        return match ($statut) {
            'a_virer' => 'À virer',
            'vire' => 'Viré',
            default => 'À virer',
        };
    }

    /**
     * Variante de badge associee a un statut de reversement.
     */
    public static function statutVirementVariant(?string $statut): string
    {
        return match ($statut) {
            'a_virer' => 'amber',
            'vire' => 'emerald',
            default => 'stone',
        };
    }

    /**
     * Libelle lisible du canal de collecte d'un paiement.
     */
    public static function canalPaiement(?string $canal): string
    {
        return match ($canal) {
            'collecteur' => 'Via la plateforme',
            default => 'Direct',
        };
    }

    /**
     * Date lisible en francais (aucun mois abrege en anglais).
     */
    public static function date(?CarbonInterface $date, string $format = 'd M Y'): string
    {
        if (! $date) {
            return '—';
        }

        return Carbon::instance($date)
            ->locale(app()->getLocale())
            ->translatedFormat($format);
    }

    /**
     * Date et heure lisibles en francais.
     */
    public static function dateHeure(?CarbonInterface $date): string
    {
        if (! $date) {
            return '—';
        }

        return self::date($date, 'd M Y').' à '.self::date($date, 'H:i');
    }
}
