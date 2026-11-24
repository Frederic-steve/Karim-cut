<?php

namespace App\Notifications;

use App\Support\Libelle;

/**
 * Envoyée au professionnel lorsqu'un paiement est enregistré sur une commande.
 */
class PaymentRecordedNotification extends KcNotification
{
    public function __construct(
        public string $clientName,
        public string $service,
        public string $montant,
        public string $url,
    ) {}

    protected function payload(): array
    {
        $params = [
            'client' => $this->clientName,
            'montant' => $this->montant,
            'service' => $this->service,
        ];

        return [
            'title' => Libelle::notifFr('titre.paiement', $params, 'Paiement enregistré'),
            'message' => Libelle::notifFr(
                'message.paiement',
                $params,
                $this->clientName.' a enregistré un paiement de '.$this->montant.' pour « '.$this->service.' ».'
            ),
            'title_key' => 'titre.paiement',
            'message_key' => 'message.paiement',
            'params' => $params,
            'type' => 'paiement',
            'url' => $this->url,
        ];
    }
}
