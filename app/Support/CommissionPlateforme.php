<?php

namespace App\Support;

use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Setting;

/**
 * Repartition d'un montant entre la plateforme et le professionnel.
 *
 * Le taux de commission est fige sur la commande au moment de la
 * reservation : un changement ulterieur du taux global ne doit pas
 * reecrire l'historique financier. Les commandes anterieures (sans taux
 * fige) utilisent le taux global actuel.
 *
 * La commission depend du canal de paiement (spec §19, modele A) :
 *
 *  - `collecteur` : l'argent transite par le numero de la plateforme, qui
 *    preleve sa commission et reverse le net au professionnel ;
 *  - `direct` : le client a paye le professionnel sur place, l'argent n'a
 *    jamais passe par la plateforme. Aucune commission n'est prelevee : il
 *    n'existe aucun circuit de recouvrement, et la plateforme tire ses
 *    revenus des abonnements des professionnels (spec §22).
 *
 * Le calcul vit dans une classe de support unique pour que tous les points
 * d'entree (paiement direct, paiement via le collecteur de la plateforme)
 * repartissent le montant de facon identique.
 */
final class CommissionPlateforme
{
    /**
     * Repartition du montant total d'une commande pour un canal donne.
     *
     * @param  string  $canal  `Paiement::CANAL_COLLECTEUR` ou `Paiement::CANAL_DIRECT`
     * @return array{montant: int, commission: int, montant_net: int, taux: float}
     */
    public static function repartition(Commande $commande, string $canal): array
    {
        $taux = $commande->taux_commission !== null
            ? (float) $commande->taux_commission
            : Setting::numericFor(ReglagesPlateforme::CLE_COMMISSION, 5.0);

        $montant = (int) round((float) ($commande->montant_total ?? 0));

        // Sur le canal direct, la plateforme ne preleve rien : l'argent
        // n'est jamais passe par elle.
        $commission = $canal === Paiement::CANAL_COLLECTEUR
            ? (int) round($montant * ($taux / 100))
            : 0;

        return [
            'montant' => $montant,
            'commission' => $commission,
            'montant_net' => $montant - $commission,
            'taux' => $taux,
        ];
    }
}
