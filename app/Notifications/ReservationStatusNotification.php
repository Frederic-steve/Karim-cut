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
    ) {}

    protected function payload(): array
    {
        [$cle, $titre, $modele] = match ($this->statut) {
            'confirmee' => ['reservation_confirmee', 'Réservation confirmée', 'a été confirmée par le professionnel'],
            'refusee' => ['reservation_refusee', 'Réservation refusée', 'a été refusée par le professionnel'],
            'annulee' => ['reservation_annulee', 'Réservation annulée', 'a été annulée par le professionnel'],
            'terminee' => ['reservation_terminee', 'Prestation terminée', 'a été réalisée par le professionnel'],
            'no_show' => ['reservation_absent', 'Client absent', 'n’a pas honoré le rendez-vous'],
            default => ['reservation_maj', 'Réservation mise à jour', 'a été mise à jour par le professionnel'],
        };

        $params = [
            'service' => $this->service,
            'date' => $this->date,
        ];

        return [
            'title' => Libelle::notifFr('titre.'.$cle, $params, $titre),
            'message' => Libelle::notifFr(
                'message.'.$cle,
                $params,
                'Votre réservation « '.$this->service.' » du '.$this->date.' '.$modele.'.'
            ),
            'title_key' => 'titre.'.$cle,
            'message_key' => 'message.'.$cle,
            'params' => $params,
            'type' => 'reservation',
            'url' => $this->url,
            'statut' => $this->statut,
            'statut_libelle' => Libelle::statutCommande($this->statut),
        ];
    }
}
