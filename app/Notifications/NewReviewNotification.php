<?php

namespace App\Notifications;

class NewReviewNotification extends KcNotification
{
    public function __construct(
        public string $clientName,
        public int $note,
        public string $message,
    ) {
    }

    protected function payload(): array
    {
        return [
            'title' => 'Nouvel avis client',
            'message' => $this->clientName.' a laissé une note de '.$this->note.'/5 : '.$this->message,
            'type' => 'review',
        ];
    }
}
