<?php

namespace App\Notifications;

use App\Support\Libelle;

/**
 * Envoyée au professionnel lorsqu'un reversement est prepares.
 *
 * Le client a regle via le numero collecteur de la plateforme : la
 * commission est prelevee et le net est du au professionnel. Le virement
 * effectif est execute par l'administration depuis le compte collecteur.
 */
class ReversementEnAttenteNotification extends KcNotification
{
    public function __construct(
        public string $clientName,
        public string $service,
        public string $montantNet,
        public string $url,
    ) {}

    protected function payload(): array
    {
        $params = [
            'client' => $this->clientName,
            'service' => $this->service,
            'montant' => $this->montantNet,
        ];

        return [
            'title' => Libelle::notifFr('titre.reversement_attente', $params, 'Reversement en attente'),
            'message' => Libelle::notifFr(
                'message.reversement_attente',
                $params,
                $this->clientName.' a réglé « '.$this->service.' » via la plateforme. Un reversement de '.$this->montantNet.' est à virer sur votre compte Mobile Money.'
            ),
            'title_key' => 'titre.reversement_attente',
            'message_key' => 'message.reversement_attente',
            'params' => $params,
            'type' => 'paiement',
            'url' => $this->url,
        ];
    }
}
