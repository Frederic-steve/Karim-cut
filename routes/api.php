<?php

use App\Http\Controllers\Api\ConnexionController;
use Illuminate\Broadcasting\BroadcastController;
use Illuminate\Support\Facades\Route;

/*
| API de l'application Android (version 1). Authentification par jeton
| Laravel Sanctum : en-tete « Authorization: Bearer <jeton> ».
| Documentation : docs/FEATURES.md, section « Messagerie ».
*/

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('/connexion', [ConnexionController::class, 'connexion'])
        ->middleware('throttle:10,1')
        ->name('connexion');

    Route::middleware(['auth:sanctum', 'verified'])->group(function () {
        Route::post('/deconnexion', [ConnexionController::class, 'deconnexion'])->name('deconnexion');
        Route::get('/moi', [ConnexionController::class, 'moi'])->name('moi');

        // Autorisation des canaux prives Reverb pour Android.
        Route::post('/broadcasting/auth', [BroadcastController::class, 'authenticate'])->name('broadcasting.auth');

        Route::prefix('messagerie')->name('messagerie.')->group(base_path('routes/messagerie.php'));
    });
});
