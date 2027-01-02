<?php

namespace App\Notifications;

use App\Support\Libelle;

/**
 * Appel audio auquel le destinataire n'a pas repondu.
 */
class AppelManqueNotification extends KcNotification
{
    public function __construct(
        public string $appelant,
        public string $url,
    ) {}

    protected function payload(): array
    {
        $params = ['appelant' => $this->appelant];

        return [
            'title' => Libelle::notifFr('titre.appel_manque', $params, 'Appel manqué'),
            'message' => Libelle::notifFr('message.appel_manque', $params, $this->appelant.' a essayé de vous appeler.'),
            'title_key' => 'titre.appel_manque',
            'message_key' => 'message.appel_manque',
            'params' => $params,
            'type' => 'message',
            'url' => $this->url,
        ];
    }
}
