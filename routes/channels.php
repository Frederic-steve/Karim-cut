<?php

use App\Models\Commande;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
| Canaux prives de la messagerie. Chaque abonnement est verifie ici, pour le
| site web (session) comme pour Android (jeton Sanctum).
*/

// Conversation d'une reservation : son client et son professionnel seulement.
Broadcast::channel('conversation.{commande}', function (User $user, Commande $commande) {
    return $user->id === $commande->client_id || $user->id === $commande->prestataire_id;
});

// Presence dans une conversation (indicateur « en ligne »), Echo.join('en-ligne.{id}').
Broadcast::channel('en-ligne.{commande}', function (User $user, Commande $commande) {
    if ($user->id !== $commande->client_id && $user->id !== $commande->prestataire_id) {
        return false;
    }

    return ['id' => $user->id];
});

// Canal personnel : activite des conversations et appels entrants.
Broadcast::channel('utilisateur.{id}', function (User $user, int $id) {
    return $user->id === $id;
});
