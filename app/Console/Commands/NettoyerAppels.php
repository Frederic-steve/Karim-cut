<?php

namespace App\Console\Commands;

use App\Http\Controllers\AppelController;
use Illuminate\Console\Command;

/**
 * Termine les appels audio abandonnes (sonnerie sans reponse, communication
 * restee ouverte apres une coupure) et previent l'appele d'un appel manque.
 */
class NettoyerAppels extends Command
{
    protected $signature = 'karimcut:nettoyer-appels';

    protected $description = 'Termine les appels audio abandonnes';

    public function handle(): int
    {
        $this->info(AppelController::nettoyer().' appel(s) termine(s).');

        return self::SUCCESS;
    }
}
