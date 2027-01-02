<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Evenement temps reel de la messagerie (site web et Android).
 *
 * Diffuse immediatement (sans file d'attente) sur un canal prive :
 *  - `conversation.{commande}` : participants de la conversation ;
 *  - `utilisateur.{id}` : un seul utilisateur (activite, appels).
 * Les autorisations des canaux sont dans routes/channels.php.
 */
class DiffusionMessagerie implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    /**
     * @param  array<string, mixed>  $donnees
     */
    public function __construct(
        public string $canal,
        public string $nom,
        public array $donnees,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel($this->canal)];
    }

    public function broadcastAs(): string
    {
        return $this->nom;
    }

    public function broadcastWith(): array
    {
        return $this->donnees;
    }
}
