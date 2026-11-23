<?php

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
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
        Vite::prefetch(concurrency: 3);

        // Les ecouteurs du dossier `app/Listeners` sont decouverts
        // automatiquement par Laravel : aucun enregistrement manuel n'est
        // necessaire (un enregistrement explicite les enrollerait deux fois).
    }
}
