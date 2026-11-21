<?php

namespace App\Policies;

use App\Models\Commande;
use App\Models\User;

/**
 * Autorisations sur les commandes (réservations).
 *
 * Centralise les vérifications qui étaient faites « à la main » dans les
 * contrôleurs : seuls le client et le professionnel concernés ont accès à
 * une commande.
 */
class CommandePolicy
{
    /**
     * L'utilisateur participe-t-il à la commande ?
     *
     * L'employe du salon auquel la reservation est confiee y participe
     * aussi : il doit pouvoir consulter la reservation qu'il realise.
     */
    public function view(User $user, Commande $commande): bool
    {
        return $user->id === $commande->client_id
            || $user->id === $commande->prestataire_id
            || $this->estEmployeAssigne($user, $commande);
    }

    /**
     * Seul le professionnel concerné modifie la commande.
     */
    public function update(User $user, Commande $commande): bool
    {
        return $user->id === $commande->prestataire_id;
    }

    /**
     * L'employe assigné peut-il poser ce statut sur la commande ?
     *
     * L'employe confirme la reservation sur place, la cloture ou signale une
     * absence. Le refus et l'annulation restent des decisions du
     * professionnel ou du client.
     */
    public function updateStatut(User $user, Commande $commande, string $statut): bool
    {
        if (! $this->estEmployeAssigne($user, $commande)) {
            return false;
        }

        return in_array($statut, [
            Commande::STATUT_CONFIRMEE,
            Commande::STATUT_TERMINEE,
            Commande::STATUT_NO_SHOW,
        ], true);
    }

    /**
     * Le client concerné peut-il annuler la commande ?
     *
     * L'annulation est possible tant que la prestation n'a pas eu lieu : la
     * commande ne doit donc pas etre deja terminee, refusee ou annulee.
     */
    public function cancel(User $user, Commande $commande): bool
    {
        return $user->id === $commande->client_id
            && in_array($commande->statut, [
                Commande::STATUT_EN_ATTENTE,
                Commande::STATUT_CONFIRMEE,
            ], true);
    }

    /**
     * Le client concernés peut-il reprogrammer la commande ?
     */
    public function reschedule(User $user, Commande $commande): bool
    {
        return $user->id === $commande->client_id
            && in_array($commande->statut, [
                Commande::STATUT_EN_ATTENTE,
                Commande::STATUT_CONFIRMEE,
            ], true);
    }

    /**
     * La reservation est-elle confiee a cet employe ?
     *
     * Le lien passe par la fiche employe : c'est le compte de connexion de
     * l'employe qui est compare, pas le professionnel qui l'emploie.
     */
    private function estEmployeAssigne(User $user, Commande $commande): bool
    {
        if ($commande->employee_id === null) {
            return false;
        }

        return $commande->employee?->user_id === $user->id;
    }
}
