<?php

namespace App\Support;

use App\Models\Commande;
use App\Models\Setting;

/**
 * Repartition d'un montant entre la plateforme et le professionnel.
 *
 * Le taux de commission est fige sur la commande au moment de la
 * reservation : un changement ulterieur du taux global ne doit pas
 * reecrire l'historique financier. Les commandes anterieures (sans taux
 * fige) utilisent le taux global actuel.
 *
 * Le calcul vit dans une classe de support unique pour que tous les points
 * d'entree (paiement direct, paiement via le collecteur de la plateforme)
 * repartissent le montant de facon identique.
 */
final class CommissionPlateforme
{
    /**
     * Repartition du montant total d'une commande.
     *
     * @return array{montant: int, commission: int, montant_net: int, taux: float}
     */
    public static function repartition(Commande $commande): array
    {
        $taux = $commande->taux_commission !== null
            ? (float) $commande->taux_commission
            : Setting::numericFor(ReglagesPlateforme::CLE_COMMISSION, 5.0);

        $montant = (int) round((float) ($commande->montant_total ?? 0));
        $commission = (int) round($montant * ($taux / 100));

        return [
            'montant' => $montant,
            'commission' => $commission,
            'montant_net' => $montant - $commission,
            'taux' => $taux,
        ];
    }
}
