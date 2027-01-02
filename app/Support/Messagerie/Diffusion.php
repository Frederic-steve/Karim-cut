<?php

namespace App\Support\Messagerie;

use App\Events\DiffusionMessagerie;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Envoi des evenements temps reel, tolerant aux pannes.
 *
 * Si le serveur Reverb est arrete, l'action (envoi, lecture, appel) reste
 * enregistree : les clients la retrouvent a la prochaine synchronisation.
 */
final class Diffusion
{
    /**
     * @param  array<string, mixed>  $donnees
     */
    public static function conversation(int $commandeId, string $nom, array $donnees, bool $saufMoi = false): void
    {
        self::envoyer("conversation.{$commandeId}", $nom, $donnees, $saufMoi);
    }

    /**
     * @param  array<string, mixed>  $donnees
     */
    public static function utilisateur(int $userId, string $nom, array $donnees): void
    {
        self::envoyer("utilisateur.{$userId}", $nom, $donnees, false);
    }

    /**
     * @param  array<string, mixed>  $donnees
     */
    private static function envoyer(string $canal, string $nom, array $donnees, bool $saufMoi): void
    {
        try {
            // event() et non broadcast() : la diffusion a lieu ici, dans le try,
            // et non a la destruction de l'objet (ou une erreur echapperait).
            $evenement = new DiffusionMessagerie($canal, $nom, $donnees);

            if ($saufMoi) {
                $evenement->dontBroadcastToCurrentUser();
            }

            event($evenement);
        } catch (Throwable $exception) {
            Log::warning('Diffusion temps reel non delivree', [
                'canal' => $canal,
                'evenement' => $nom,
                'erreur' => $exception->getMessage(),
            ]);
        }
    }
}
