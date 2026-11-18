<?php

namespace App\Support;

use App\Models\Commande;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Disponibilite d'un professionnel pour une journee.
 *
 * Deux questions sont traitees ici :
 *
 *  1. le jour demande est-il ouvert par le professionnel (planning) ?
 *  2. reste-t-il de la place dans la journee ?
 *
 * Le formulaire de reservation ne demande qu'une date (le choix de l'heure
 * n'est pas encore dans le cahier des charges). La journee est donc modelisee
 * comme une fenetre d'ouverture : chaque rendez-vous occupe `duree_minutes`
 * de cette fenetre, et la reservation est refusee quand la place manque.
 */
final class ReservationPlanning
{
    /**
     * Place restante dans la journee ?
     *
     * @param  int|null  $commandeIgnoree  commande a exclure du calcul (reprogrammation)
     */
    public static function placeDisponible(
        User $prestataire,
        CarbonInterface $date,
        int $dureeMinutes,
        ?int $commandeIgnoree = null,
    ): bool {
        $fenetre = self::fenetre($prestataire, $date);

        // Jour ferme ou fenetre non exploitable : le controle est assure par
        // `jourOuvert()`, on ne bloque pas une seconde fois ici.
        if ($fenetre === null) {
            return true;
        }

        $capacite = $fenetre['fin'] - $fenetre['debut'];
        $occupe = self::dureeOccupee($prestataire, $date, $commandeIgnoree);

        return ($occupe + $dureeMinutes) <= $capacite;
    }

    /**
     * Le professionnel a-t-il configure son planning ?
     *
     * Un professionnel qui n'a pas encore saisi ses horaires ne peut pas
     * etre refuse : on ignore alors ses planning et on laisse la reservation
     * passer (le planning reste decoratif jusqu'a sa premiere saisie).
     */
    public static function planningConfigure(User $prestataire): bool
    {
        return $prestataire->disponibilites()->exists();
    }

    /**
     * Le jour demande est-il ouvert par le professionnel ?
     */
    public static function jourOuvert(User $prestataire, CarbonInterface $date): bool
    {
        if (! self::planningConfigure($prestataire)) {
            return true;
        }

        $disponibilite = $prestataire->disponibilites()
            ->where('jour_semaine', self::jourSemaine($date))
            ->first();

        // Jour non renseigne dans le planning : le professionnel n'a pas
        // declare ce jour, il n'est donc pas ferme.
        if ($disponibilite === null) {
            return true;
        }

        return (bool) $disponibilite->ouvert;
    }

    /**
     * Fenetre d'ouverture du jour, en minutes depuis minuit.
     *
     * @return array{debut: int, fin: int}|null
     */
    public static function fenetre(User $prestataire, CarbonInterface $date): ?array
    {
        $disponibilite = $prestataire->disponibilites()
            ->where('jour_semaine', self::jourSemaine($date))
            ->first();

        if ($disponibilite === null || ! $disponibilite->ouvert) {
            return null;
        }

        $debut = self::minutes($disponibilite->heure_debut);
        $fin = self::minutes($disponibilite->heure_fin);

        if ($debut === null || $fin === null || $fin <= $debut) {
            return null;
        }

        return ['debut' => $debut, 'fin' => $fin];
    }

    /**
     * Duree deja occupee dans la journee (en minutes).
     *
     * Les commandes annulees ou refusees ne bloquent plus le creneau.
     */
    public static function dureeOccupee(
        User $prestataire,
        CarbonInterface $date,
        ?int $commandeIgnoree = null,
    ): int {
        return (int) Commande::query()
            ->where('prestataire_id', $prestataire->id)
            ->whereDate('date_rendez_vous', $date->toDateString())
            ->whereIn('statut', [
                Commande::STATUT_EN_ATTENTE,
                Commande::STATUT_CONFIRMEE,
                Commande::STATUT_TERMINEE,
                Commande::STATUT_NO_SHOW,
            ])
            ->when(
                $commandeIgnoree !== null,
                fn ($query) => $query->where('id', '!=', $commandeIgnoree),
            )
            ->sum('duree_minutes');
    }

    /**
     * Jour de la semaine au format du planning (1 = lundi … 7 = dimanche).
     */
    public static function jourSemaine(CarbonInterface $date): int
    {
        return $date->dayOfWeekIso;
    }

    /**
     * Heure « HH:MM » exprimee en minutes depuis minuit.
     */
    private static function minutes(?string $heure): ?int
    {
        if (! is_string($heure) || ! preg_match('/^(\d{1,2}):(\d{2})/', $heure, $captures)) {
            return null;
        }

        return ((int) $captures[1] * 60) + (int) $captures[2];
    }
}
