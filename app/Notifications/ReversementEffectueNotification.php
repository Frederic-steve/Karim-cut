<?php

namespace App\Notifications;

use App\Support\Libelle;

/**
 * Envoyée au professionnel lorsque son reversement est execute.
 */
class ReversementEffectueNotification extends KcNotification
{
    public function __construct(
        public string $montantNet,
        public string $numero,
        public string $url,
    ) {}

    protected function payload(): array
    {
        $params = [
            'montant' => $this->montantNet,
            'numero' => $this->numero,
        ];

        return [
            'title' => Libelle::notifFr('titre.reversement_effectue', $params, 'Reversement effectué'),
            'message' => Libelle::notifFr(
                'message.reversement_effectue',
                $params,
                'Le reversement de '.$this->montantNet.' a été viré sur votre compte Mobile Money '.$this->numero.'.'
            ),
            'title_key' => 'titre.reversement_effectue',
            'message_key' => 'message.reversement_effectue',
            'params' => $params,
            'type' => 'paiement',
            'url' => $this->url,
        ];
    }
}
