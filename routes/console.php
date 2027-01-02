<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Expiration automatique des abonnements echus : le professionnel qui n'a
// plus d'offre active retrouve les quotas de l'offre gratuite.
Schedule::command('karimcut:expire-abonnements')
    ->dailyAt('00:15')
    ->name('karim-cut:expire-abonnements')
    ->withoutOverlapping();

// Appels audio abandonnes (sonnerie sans reponse, coupure reseau).
Schedule::command('karimcut:nettoyer-appels')
    ->everyMinute()
    ->name('karim-cut:nettoyer-appels')
    ->withoutOverlapping();
