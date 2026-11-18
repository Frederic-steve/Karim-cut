<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Base commune aux notifications KARIM-CUT.
 *
 * Normalise le format de la charge utile stockee en base (canal `database`) :
 * `title`, `message`, `type`, `url` et `sent_at`.
 *
 * `sent_at` est un horodatage à micro-seconde. La colonne `created_at` de la
 * table `notifications` est exprimée à la seconde : sans ce marqueur, deux
 * notifications créées dans la même seconde sont ordonnées de façon arbitraire
 * par la base (l'ordre de la cloche devient aléatoire).
 */
abstract class KcNotification extends Notification
{
    use Queueable;

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return array_merge([
            'title' => 'Notification',
            'message' => '',
            'type' => 'info',
            'url' => null,
        ], $this->payload(), [
            'sent_at' => microtime(true),
        ]);
    }

    /**
     * Contenu propre à la notification.
     *
     * @return array<string, mixed>
     */
    abstract protected function payload(): array;
}
