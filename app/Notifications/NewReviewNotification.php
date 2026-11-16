<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewReviewNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $clientName,
        public int $note,
        public string $message,
    ) {
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Nouvel avis client',
            'message' => $this->clientName . ' a laissé une note de ' . $this->note . '/5 : ' . $this->message,
            'type' => 'review',
        ];
    }
}
