<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * E-mail de verification de l'adresse, aux couleurs de KARIM CUT.
 *
 * Reprend le lien signe de Laravel (meme route, meme duree de validite) ;
 * seul le texte change : il est redige dans la langue active au moment de
 * l'envoi (francais ou anglais) au lieu du modele anglais par defaut.
 */
class VerificationAdresseEmail extends VerifyEmail
{
    protected function buildMailMessage($url): MailMessage
    {
        $minutes = (int) config('auth.verification.expire', 60);

        return (new MailMessage)
            ->subject(__('ui.verification_email.subject'))
            ->greeting(__('ui.verification_email.greeting'))
            ->line(__('ui.verification_email.intro'))
            ->action(__('ui.verification_email.action'), $url)
            ->line(__('ui.verification_email.expire', ['minutes' => $minutes]))
            ->line(__('ui.verification_email.ignore'))
            ->salutation(__('ui.verification_email.salutation'));
    }
}
