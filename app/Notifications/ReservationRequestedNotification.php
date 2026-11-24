<?php

namespace App\Notifications;

use App\Support\Libelle;

/**
 * Envoyée au professionnel lorsqu'un client demande une réservation.
 */
class ReservationRequestedNotification extends KcNotification
{
    public function __construct(
        public string $clientName,
        public string $service,
        public string $date,
        public string $url,
    ) {}

    protected function payload(): array
    {
        $params = [
            'client' => $this->clientName,
            'service' => $this->service,
            'date' => $this->date,
        ];

        return [
            'title' => Libelle::notifFr('titre.demande_reservation', $params, 'Nouvelle demande de réservation'),
            'message' => Libelle::notifFr(
                'message.demande_reservation',
                $params,
                $this->clientName.' a demandé « '.$this->service.' » pour le '.$this->date.'.'
            ),
            'title_key' => 'titre.demande_reservation',
            'message_key' => 'message.demande_reservation',
            'params' => $params,
            'type' => 'reservation',
            'url' => $this->url,
        ];
    }
}
