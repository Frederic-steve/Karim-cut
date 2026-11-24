<?php

namespace App\Notifications;

use App\Support\Libelle;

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
        $params = [
            'client' => $this->clientName,
            'montant' => $this->montant,
            'prestataire' => $this->prestataire,
            'montant_net' => $this->montantNet,
        ];

        return [
            'title' => Libelle::notifFr('titre.paiement_collecteur', $params, 'Paiement reçu via le collecteur'),
            'message' => Libelle::notifFr(
                'message.paiement_collecteur',
                $params,
                $this->clientName.' a réglé '.$this->montant.' pour '.$this->prestataire.'. Un reversement de '.$this->montantNet.' est à virer.'
            ),
            'title_key' => 'titre.paiement_collecteur',
            'message_key' => 'message.paiement_collecteur',
            'params' => $params,
            'type' => 'paiement',
            'url' => $this->url,
        ];
    }
}
