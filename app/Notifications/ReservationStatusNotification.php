<?php

namespace App\Notifications;

use App\Support\Libelle;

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
        [$titre, $modele] = match ($this->statut) {
            'confirmee' => ['Réservation confirmée', 'a été confirmée par le professionnel'],
            'refusee' => ['Réservation refusée', 'a été refusée par le professionnel'],
            'annulee' => ['Réservation annulée', 'a été annulée par le professionnel'],
            'terminee' => ['Prestation terminée', 'a été réalisée par le professionnel'],
            'no_show' => ['Client absent', 'n’a pas honoré le rendez-vous'],
            default => ['Réservation mise à jour', 'a été mise à jour par le professionnel'],
        };

        return [
            'title' => $titre,
            'message' => 'Votre réservation « '.$this->service.' » du '.$this->date.' '.$modele.'.',
            'type' => 'reservation',
            'url' => $this->url,
            'statut' => $this->statut,
            'statut_libelle' => Libelle::statutCommande($this->statut),
        ];
    }
}
