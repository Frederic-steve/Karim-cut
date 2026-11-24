<?php

namespace App\Notifications;

use App\Support\Libelle;

class NewReviewNotification extends KcNotification
{
    public function __construct(
        public string $clientName,
        public int $note,
        public string $message,
    ) {}

    protected function payload(): array
    {
        $params = [
            'client' => $this->clientName,
            'note' => (string) $this->note,
            'message' => $this->message,
        ];

        return [
            'title' => Libelle::notifFr('titre.avis', $params, 'Nouvel avis client'),
            'message' => Libelle::notifFr(
                'message.avis',
                $params,
                $this->clientName.' a laissé une note de '.$this->note.'/5 : '.$this->message
            ),
            'title_key' => 'titre.avis',
            'message_key' => 'message.avis',
            'params' => $params,
            'type' => 'review',
        ];
    }
}
