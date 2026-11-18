<?php

namespace App\Policies;

use App\Models\Commande;
use App\Models\Review;
use App\Models\User;

/**
 * Autorisations sur les avis clients.
 *
 * Seul le client de la commande peut laisser (ou corriger) un avis sur la
 * prestation qu'il a réservée.
 */
class ReviewPolicy
{
    /**
     * L'utilisateur peut-il consulter l'avis ?
     */
    public function view(User $user, Review $review): bool
    {
        return $user->id === $review->client_id || $user->id === $review->prestataire_id;
    }

    /**
     * L'utilisateur peut-il laisser un avis sur cette commande ?
     */
    public function create(User $user, Commande $commande): bool
    {
        return $user->id === $commande->client_id;
    }
}
