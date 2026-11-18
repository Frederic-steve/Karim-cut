<?php

namespace App\Support;

use App\Models\Abonnement;
use App\Models\User;

/**
 * Quotas applicables a un professionnel, d'apres son offre en cours.
 *
 * L'offre de reference est l'offre gratuite (« free ») : un professionnel
 * sans abonnement actif, dont l'abonnement a expire, ou dont la demande est
 * encore en attente de validation reste donc limite.
 */
final class PlanLimites
{
    /**
     * Offre de reference : l'offre gratuite.
     */
    public const OFFRE_PAR_DEFAUT = 'free';

    /**
     * Offre en cours du professionnel.
     *
     * Seule une offre « active » et non echue compte ; une demande en
     * attente de validation ne donne pas encore accès aux quotas payants.
     */
    public static function offreActive(User $prestataire): string
    {
        $abonnement = $prestataire->abonnements()
            ->where('statut', Abonnement::STATUT_ACTIF)
            ->where(fn ($query) => $query->whereNull('fin')->orWhere('fin', '>', now()))
            ->latest()
            ->first();

        $offre = $abonnement?->offre ?? self::OFFRE_PAR_DEFAUT;

        return array_key_exists($offre, config('abonnements.plans', []))
            ? $offre
            : self::OFFRE_PAR_DEFAUT;
    }

    /**
     * Nombre maximum de prestations autorisees (null : illimite).
     */
    public static function prestationsMax(User $prestataire): ?int
    {
        $offre = self::offreActive($prestataire);
        $limite = config("abonnements.limites.{$offre}.prestations");

        return $limite === null ? null : (int) $limite;
    }

    /**
     * Le professionnel a-t-il atteint son quota de prestations ?
     */
    public static function quotaPrestationsAtteint(User $prestataire): bool
    {
        $limite = self::prestationsMax($prestataire);

        if ($limite === null) {
            return false;
        }

        return $prestataire->services()->count() >= $limite;
    }
}
