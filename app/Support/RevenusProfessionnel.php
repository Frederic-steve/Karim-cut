<?php

namespace App\Support;

use App\Models\Paiement;

/**
 * Revenus reels d'un professionnel, canal par canal (spec §19).
 *
 * Les deux canaux de paiement ne se mesurent pas de la meme facon :
 *
 *  - `collecteur` : l'argent a transite par le numero de la plateforme, la
 *    commission a ete prelevee, le professionnel recoit le net ;
 *  - `direct` : le client a paye le professionnel sur place, l'argent n'est
 *    jamais passe par la plateforme : le professionnel a recu la totalite du
 *    montant et la plateforme n'a rien preleve.
 *
 * Additionner le `montant_net` des deux canaux sous-estime le revenu d'un
 * reglement direct : la commission du canal direct n'est pas encaissee par la
 * plateforme, elle ne doit pas etre retranchee du revenu du professionnel.
 *
 * Les paiements dont le canal est nul (lignes anterieures a l'ajout du canal)
 * sont traites comme des reglements directs, de la meme maniere que dans
 * l'espace d'administration.
 */
class RevenusProfessionnel
{
    /**
     * Montants agreges des reglements encaisses d'un professionnel.
     *
     * @return array{revenus: float, direct: float, collecteur: float, commission: float, encaisses: int}
     */
    public static function calculer(int $prestataireId): array
    {
        $agregat = Paiement::query()
            ->where('prestataire_id', $prestataireId)
            ->whereIn('statut', Paiement::STATUTS_PAYES)
            ->selectRaw('COUNT(*) as encaisses')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN canal = ? THEN montant_net ELSE montant END), 0) as revenus',
                [Paiement::CANAL_COLLECTEUR]
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN canal = ? THEN montant_net ELSE 0 END), 0) as collecteur',
                [Paiement::CANAL_COLLECTEUR]
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN canal IS NULL OR canal != ? THEN montant ELSE 0 END), 0) as direct',
                [Paiement::CANAL_COLLECTEUR]
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN canal = ? THEN commission ELSE 0 END), 0) as commission',
                [Paiement::CANAL_COLLECTEUR]
            )
            // Les reglements directs portent une commission historique : la
            // plateforme ne la reclame plus (spec §19, modele A), elle ne
            // compte donc que ce qu'elle a reellement encaisse.
            ->first();

        return [
            // Ce que le professionnel a gagne sur l'ensemble de ses reglements.
            'revenus' => (float) ($agregat->revenus ?? 0),
            // Part encaissee au salon, dans la poche du professionnel.
            'direct' => (float) ($agregat->direct ?? 0),
            // Part qui doit lui etre reversee apres prelevement de la commission.
            'collecteur' => (float) ($agregat->collecteur ?? 0),
            // Commission reellement prelevee par la plateforme : seul le canal
            // collecteur fait transiter l'argent par la plateforme.
            'commission' => (float) ($agregat->commission ?? 0),
            'encaisses' => (int) ($agregat->encaisses ?? 0),
        ];
    }

    /**
     * Revenu du professionnel sur un paiement precis.
     *
     * Un reglement au salon lui laisse la totalite du montant ; un reglement
     * passe par le collecteur lui laisse le net, la commission etant prelevee.
     */
    public static function revenuPaiement(Paiement $paiement): float
    {
        return $paiement->canal === Paiement::CANAL_COLLECTEUR
            ? (float) $paiement->montant_net
            : (float) $paiement->montant;
    }

    /**
     * Commission effectivement prelevee par la plateforme sur un paiement.
     *
     * Seuls les reglements passes par le numero collecteur en supportent une
     * (spec §19, modele A) : sur un reglement au salon, la plateforme
     * n'intervient pas dans la transaction.
     */
    public static function commissionApplicable(Paiement $paiement): float
    {
        return $paiement->canal === Paiement::CANAL_COLLECTEUR
            ? (float) $paiement->commission
            : 0.0;
    }
}
