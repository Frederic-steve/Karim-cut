<?php

namespace App\Notifications;

use App\Support\Libelle;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Base commune aux notifications KARIM-CUT.
 *
 * Normalise le format de la charge utile stockee en base (canal `database`) :
 * `title`, `message`, `type`, `url` et `sent_at`.
 *
 * Une notification porte aussi `title_key`, `message_key` et `params` : ces
 * trois champs permettent de retraduire le texte au moment de l'affichage,
 * dans la langue du lecteur (voir `App\Support\NotificationFeed`). Les
 * textes enregistres restent en francais : ils servent de repli et
 * d'objet de l'e-mail.
 *
 * `sent_at` est un horodatage à micro-seconde. La colonne `created_at` de la
 * table `notifications` est exprimée à la seconde : sans ce marqueur, deux
 * notifications créées dans la même seconde sont ordonnées de façon arbitraire
 * par la base (l'ordre de la cloche devient aléatoire).
 *
 * Le canal `mail` est optionnel : une notification l'active en passant
 * `$avecEmail` a `true` et en surchargeant `emailPayload()`. L'e-mail est
 * alors envoye en plus de la notification interne.
 */
abstract class KcNotification extends Notification
{
    use Queueable;

    /**
     * Le canal `mail` est-il active en plus du canal `database` ?
     */
    protected bool $avecEmail = false;

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return $this->avecEmail ? ['database', 'mail'] : ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return array_merge([
            'title' => Libelle::notifFr('titre.generique', [], 'Notification'),
            'message' => '',
            'type' => 'info',
            'url' => null,
        ], $this->payload(), [
            'sent_at' => microtime(true),
        ]);
    }

    /**
     * Version e-mail de la notification.
     *
     * Par defaut, le titre et le message de la notification interne sont
     * repris : seules les notifications qui demandent une mise en forme
     * particuliere surchargent cette methode.
     *
     * @return array<string, mixed>
     */
    public function toMail(object $notifiable): MailMessage
    {
        $payload = $this->payload();
        $email = $this->emailPayload();

        $message = (new MailMessage)
            ->subject($email['subject'] ?? ($payload['title'] ?? 'KARIM CUT'))
            ->greeting($email['greeting'] ?? 'Bonjour')
            ->line($email['message'] ?? ($payload['message'] ?? ''));

        foreach ((array) ($email['lines'] ?? []) as $ligne) {
            $message->line($ligne);
        }

        if (! empty($email['action_url'])) {
            $message->action(
                $email['action_text'] ?? 'Ouvrir KARIM CUT',
                $email['action_url'],
            );
        }

        return $message->salutation($email['salutation'] ?? "L'équipe KARIM CUT");
    }

    /**
     * Contenu propre à la notification.
     *
     * @return array<string, mixed>
     */
    abstract protected function payload(): array;

    /**
     * Contenu propre à l'e-mail (sujet, message, action).
     *
     * @return array<string, mixed>
     */
    protected function emailPayload(): array
    {
        return [];
    }
}
