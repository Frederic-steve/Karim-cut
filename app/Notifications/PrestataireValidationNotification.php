<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PrestataireValidationNotification extends Notification
{
    use Queueable;

    public function __construct(
        public bool $valide,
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
        return $this->valide
            ? [
                'title' => 'Profil validé',
                'message' => 'Votre fiche de salon est validée : vos prestations et votre vitrine publique sont désormais visibles par les clients.',
                'type' => 'validation',
            ]
            : [
                'title' => 'Profil non validé',
                'message' => "Votre fiche de salon n'a pas été validée. Complétez les informations manquantes et contactez l'administration pour connaître le motif.",
                'type' => 'validation',
            ];
    }
}
