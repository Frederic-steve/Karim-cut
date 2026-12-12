<?php

namespace App\Notifications;

use App\Support\Libelle;

/**
 * Promotion annoncee au client (spec §16 « promotion »).
 *
 * Le message est compose par la plateforme a partir des donnees reelles de la
 * promotion : titre, remise annoncee et periode. Le client n'a rien a saisir.
 */
class PromotionNotification extends KcNotification
{
    public function __construct(
        public string $prenom,
        public string $salon,
        public string $titre,
        public string $remise,
        public string $conditions,
        public string $url,
    ) {}

    protected function payload(): array
    {
        $params = [
            'prenom' => $this->prenom,
            'salon' => $this->salon,
            'titre' => $this->titre,
            'remise' => $this->remise,
            'conditions' => $this->conditions,
        ];

        return [
            'title' => Libelle::notifFr('titre.promotion', $params, 'Nouvelle promotion'),
            'message' => Libelle::notifFr(
                'message.promotion',
                $params,
                'Bonjour '.$this->prenom.' 👋 '.$this->salon.' vous propose « '.$this->titre
                    .' » : '.$this->remise.'. '.$this->conditions
            ),
            'title_key' => 'titre.promotion',
            'message_key' => 'message.promotion',
            'params' => $params,
            'type' => 'promotion',
            'url' => $this->url,
        ];
    }
}
