<?php

namespace App\Notifications;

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
    ) {
    }

    protected function payload(): array
    {
        return [
            'title' => 'Paiement enregistré',
            'message' => $this->clientName.' a enregistré un paiement de '.$this->montant.' pour « '.$this->service.' ».',
            'type' => 'paiement',
            'url' => $this->url,
        ];
    }
}
