<?php

namespace App\Notifications;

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
    ) {
    }

    protected function payload(): array
    {
        return [
            'title' => 'Nouvelle demande de réservation',
            'message' => $this->clientName.' a demandé « '.$this->service.' » pour le '.$this->date.'.',
            'type' => 'reservation',
            'url' => $this->url,
        ];
    }
}
