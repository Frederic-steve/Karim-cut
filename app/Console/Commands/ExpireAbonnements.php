<?php

namespace App\Console\Commands;

use App\Models\Abonnement;
use Illuminate\Console\Command;

/**
 * Expire les abonnements dont la date de fin est passee.
 *
 * Un abonnement reste « actif » en base jusqu'a ce que la tache le bascule
 * en « expire » : c'est elle qui rend l'offre inactive pour le
 * professionnel (quotas, mise en avant, visibilite).
 *
 * La commande est idempotente : elle ne touche que les abonnements encore
 * « actifs » dont la date de fin est passee.
 */
class ExpireAbonnements extends Command
{
    protected $signature = 'karimcut:expire-abonnements';

    protected $description = 'Passe en « expire » les abonnements dont la date de fin est passee';

    public function handle(): int
    {
        $nombre = Abonnement::query()
            ->where('statut', Abonnement::STATUT_ACTIF)
            ->whereNotNull('fin')
            ->where('fin', '<', now())
            ->update(['statut' => Abonnement::STATUT_EXPIRE]);

        if ($nombre === 0) {
            $this->info('Aucun abonnement a expirer.');

            return self::SUCCESS;
        }

        $this->info("{$nombre} abonnement(s) expire(s).");

        return self::SUCCESS;
    }
}
