<?php

namespace App\Support;

use App\Models\Abonnement;

/**
 * Activation d'un abonnement : regle unique, partagee par la validation du
 * Super Admin et par la confirmation d'un paiement automatique.
 *
 * Les autres abonnements actifs du compte sont clos, la periode commence
 * aujourd'hui et dure un mois (l'offre gratuite n'a pas de fin). A appeler
 * dans une transaction, sur un abonnement relu sous verrou.
 */
final class ActivationAbonnement
{
    public static function activer(Abonnement $abonnement, ?int $validePar = null): void
    {
        Abonnement::query()
            ->where('prestataire_id', $abonnement->prestataire_id)
            ->where('statut', Abonnement::STATUT_ACTIF)
            ->whereKeyNot($abonnement->id)
            ->update(['statut' => Abonnement::STATUT_EXPIRE, 'fin' => now()]);

        $debut = now();

        $abonnement->update([
            'statut' => Abonnement::STATUT_ACTIF,
            'valide_par' => $validePar,
            'debut' => $debut,
            'fin' => $abonnement->offre === 'free' ? null : $debut->copy()->addMonth(),
        ]);
    }
}
