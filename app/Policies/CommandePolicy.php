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
     */
    public function view(User $user, Commande $commande): bool
    {
        return $user->id === $commande->client_id || $user->id === $commande->prestataire_id;
    }

    /**
     * Seul le professionnel concerné modifie la commande.
     */
    public function update(User $user, Commande $commande): bool
    {
        return $user->id === $commande->prestataire_id;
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
}
