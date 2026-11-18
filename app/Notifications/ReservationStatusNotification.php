<?php

namespace App\Notifications;

/**
 * Envoyée au client lorsque le professionnel traite sa demande de réservation.
 */
class ReservationStatusNotification extends KcNotification
{
    public function __construct(
        public string $statut,
        public string $service,
        public string $date,
        public string $url,
    ) {
    }

    protected function payload(): array
    {
        $confirmee = $this->statut === 'confirmee';

        return [
            'title' => $confirmee ? 'Réservation confirmée' : 'Réservation refusée',
            'message' => $confirmee
                ? 'Votre réservation « '.$this->service.' » du '.$this->date.' a été confirmée par le professionnel.'
                : 'Votre réservation « '.$this->service.' » du '.$this->date.' a été refusée par le professionnel.',
            'type' => 'reservation',
            'url' => $this->url,
        ];
    }
}
