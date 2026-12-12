<?php

namespace App\Notifications;

use App\Support\Libelle;

/**
 * Envoyée au client lorsque le professionnel enregistre le reglement
 * recu au salon (especes ou Mobile Money verse directement au salon).
 */
class CashPaymentRecordedNotification extends KcNotification
{
    public function __construct(
        public string $prestataire,
        public string $service,
        public string $montant,
        public string $url,
    ) {}

    protected function payload(): array
    {
        $params = [
            'prestataire' => $this->prestataire,
            'montant' => $this->montant,
            'service' => $this->service,
        ];

        return [
            'title' => Libelle::notifFr('titre.paiement_especes', $params, 'Paiement au salon enregistré'),
            'message' => Libelle::notifFr(
                'message.paiement_especes',
                $params,
                'Votre règlement de '.$this->montant.' pour « '.$this->service.' » a été enregistré par '.$this->prestataire.'.'
            ),
            'title_key' => 'titre.paiement_especes',
            'message_key' => 'message.paiement_especes',
            'params' => $params,
            'type' => 'paiement',
            'url' => $this->url,
        ];
    }
}
