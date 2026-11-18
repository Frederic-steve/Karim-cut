<?php

namespace App\Policies;

use App\Models\Commande;
use App\Models\User;

/**
 * Autorisations sur la messagerie d'une commande.
 *
 * La conversation est réservée au client et au professionnel concernés.
 */
class MessagePolicy
{
    /**
     * L'utilisateur peut-il consulter la conversation ?
     */
    public function view(User $user, Commande $commande): bool
    {
        return $user->id === $commande->client_id || $user->id === $commande->prestataire_id;
    }

    /**
     * L'utilisateur peut-il écrire dans la conversation ?
     */
    public function create(User $user, Commande $commande): bool
    {
        return $this->view($user, $commande);
    }
}
