<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\KcNotification;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Envoi tolerant aux pannes de canal.
 *
 * La notification interne (canal `database`) est creee avant l'e-mail. Si le
 * transport `mail` echoue (SMTP non configure, reseau indisponible), l'echec
 * est journalise mais jamais remonte : une inscription ou une validation de
 * profil ne doit pas echouer a cause du courrier.
 */
class Notificateur
{
    /**
     * Envoie une notification a un destinataire sans jamais interrompre
     * l'action metier qui l'a declenchee.
     */
    public static function envoyer(User $destinataire, KcNotification $notification): void
    {
        try {
            $destinataire->notify($notification);
        } catch (Throwable $exception) {
            Log::warning('Notification KARIM-CUT non delivree', [
                'notification' => $notification::class,
                'destinataire_id' => $destinataire->id,
                'erreur' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Envoie une notification a tous les super administrateurs actifs.
     *
     * Un echeec d'envoi pour l'un d'eux n'interrompt pas les suivants.
     */
    public static function envoyerAuxSuperAdmins(KcNotification $notification): void
    {
        User::query()
            ->where('role', 'super_admin')
            ->where('actif', true)
            ->each(function (User $admin) use ($notification): void {
                self::envoyer($admin, $notification);
            });
    }
}
