<?php

namespace App\Notifications;

/**
 * Envoyée au professionnel lorsque son reversement est execute.
 */
class ReversementEffectueNotification extends KcNotification
{
    public function __construct(
        public string $montantNet,
        public string $numero,
        public string $url,
    ) {}

    protected function payload(): array
    {
        return [
            'title' => 'Reversement effectué',
            'message' => 'Le reversement de '.$this->montantNet.' a été viré sur votre compte Mobile Money '.$this->numero.'.',
            'type' => 'paiement',
            'url' => $this->url,
        ];
    }
}
