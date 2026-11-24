<?php

namespace App\Notifications;

use App\Support\Libelle;

/**
 * Envoyée à l'interlocuteur d'une conversation de messagerie.
 *
 * Le même notification sert dans les deux sens : c'est l'expéditeur du message
 * qui est nommé, et l'URL pointe vers la conversation du destinataire.
 */
class NewMessageNotification extends KcNotification
{
    public function __construct(
        public string $auteurName,
        public string $contenu,
        public string $url,
    ) {}

    protected function payload(): array
    {
        $extrait = trim(preg_replace('/\s+/', ' ', $this->contenu) ?? '');
        $extrait = mb_strlen($extrait) > 120 ? mb_substr($extrait, 0, 117).'…' : $extrait;

        $params = [
            'auteur' => $this->auteurName,
            'extrait' => $extrait,
        ];

        return [
            'title' => Libelle::notifFr('titre.message', $params, 'Nouveau message'),
            'message' => Libelle::notifFr(
                'message.message',
                $params,
                $this->auteurName.' vous a écrit : « '.$extrait.' »'
            ),
            'title_key' => 'titre.message',
            'message_key' => 'message.message',
            'params' => $params,
            'type' => 'message',
            'url' => $this->url,
        ];
    }
}
