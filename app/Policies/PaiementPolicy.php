<?php

namespace App\Policies;

use App\Models\Commande;
use App\Models\Paiement;
use App\Models\User;

/**
 * Autorisations sur les paiements.
 *
 * Un paiement n'est enregistrable que par un participant de la commande, et
 * seulement si la commande est payable (une commande annulée ne l'est pas).
 * Le refus de réécrire un paiement déjà enregistré est un conflit d'état, pas
 * une interdiction d'accès : il est traité par le contrôleur, qui renvoie un
 * message explicite à l'utilisateur.
 */
class PaiementPolicy
{
    /**
     * L'utilisateur peut-il consulter ce paiement ?
     */
    public function view(User $user, Paiement $paiement): bool
    {
        return $user->id === $paiement->client_id || $user->id === $paiement->prestataire_id;
    }

    /**
     * L'utilisateur peut-il enregistrer un paiement pour cette commande ?
     */
    public function create(User $user, Commande $commande): bool
    {
        $participant = $user->id === $commande->client_id || $user->id === $commande->prestataire_id;

        return $participant && $commande->peutEtrePayee();
    }

    /**
     * L'utilisateur peut-il encaisser le reglement recu au salon ?
     *
     * Seul le professionnel concerne peut declarer un reglement qu'il a
     * lui-meme recu sur place : le client declare le sien depuis son espace.
     */
    public function encaisser(User $user, Commande $commande): bool
    {
        return $user->id === $commande->prestataire_id && $commande->peutEtrePayee();
    }
}
