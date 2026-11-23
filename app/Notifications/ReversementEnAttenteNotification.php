<?php

namespace App\Notifications;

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
        return [
            'title' => 'Reversement en attente',
            'message' => $this->clientName.' a réglé « '.$this->service.' » via la plateforme. Un reversement de '.$this->montantNet.' est à virer sur votre compte Mobile Money.',
            'type' => 'paiement',
            'url' => $this->url,
        ];
    }
}
