<?php

namespace App\Notifications;

use App\Support\Libelle;

/**
 * Rappel de rendez-vous envoye au client par le professionnel (spec §16, §38).
 *
 * Le message reprend la trame du cahier des charges : un appel, le rappel du
 * rendez-vous, la prestation et son prix. Les valeurs sont construites par
 * le serveur a partir de la reservation : le navigateur n'invente rien.
 *
 * `precision` reprend le message libre du professionnel. Il est donne tel quel
 * : une donnee saisie par un utilisateur n'est jamais traduite.
 */
class RappelRendezVousNotification extends KcNotification
{
    public function __construct(
        public string $prenom,
        public string $date,
        public string $salon,
        public string $prestation,
        public string $prix,
        public string $url,
        public string $precision = '',
    ) {}

    protected function payload(): array
    {
        $params = [
            'prenom' => $this->prenom,
            'date' => $this->date,
            'salon' => $this->salon,
            'prestation' => $this->prestation,
            'prix' => $this->prix,
            'precision' => $this->precision,
        ];

        return [
            'title' => Libelle::notifFr('titre.rappel_rendez_vous', $params, 'Rappel de rendez-vous'),
            'message' => Libelle::notifFr(
                'message.rappel_rendez_vous',
                $params,
                'Bonjour '.$this->prenom.' 👋 Petit rappel : vous avez un rendez-vous le '
                    .$this->date.' chez '.$this->salon.'. Prestation : '.$this->prestation
                    .' — Prix : '.$this->prix.'.'.$this->precision
            ),
            'title_key' => 'titre.rappel_rendez_vous',
            'message_key' => 'message.rappel_rendez_vous',
            'params' => $params,
            'type' => 'rappel',
            'url' => $this->url,
        ];
    }
}
