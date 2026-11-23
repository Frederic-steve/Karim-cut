<?php

namespace App\Notifications;

/**
 * Envoyée aux super administrateurs lorsqu'un client regle via le collecteur.
 *
 * La plateforme encaisse l'argent sur son propre numero : un reversement
 * doit etre execute manuellement vers le professionnel. L'administration est
 * donc prevenue pour que la file « à virer » soit traitee.
 */
class CollecteurPaiementNotification extends KcNotification
{
    public function __construct(
        public string $clientName,
        public string $prestataire,
        public string $montant,
        public string $montantNet,
        public string $url,
    ) {}

    protected function payload(): array
    {
        return [
            'title' => 'Paiement reçu via le collecteur',
            'message' => $this->clientName.' a réglé '.$this->montant.' pour '.$this->prestataire.'. Un reversement de '.$this->montantNet.' est à virer.',
            'type' => 'paiement',
            'url' => $this->url,
        ];
    }
}
