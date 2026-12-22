<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Pas de prechargement global des pages (Vite::prefetch) : il envoyait
        // une centaine de fichiers, administration comprise, a chaque visiteur.
        // Chaque page charge ses propres fichiers a la navigation.

        // Les ecouteurs du dossier `app/Listeners` sont decouverts
        // automatiquement par Laravel : aucun enregistrement manuel n'est
        // necessaire (un enregistrement explicite les enrollerait deux fois).
    }
}
