<?php

use App\Http\Controllers\AppelController;
use App\Http\Controllers\MessagerieApiController;
use Illuminate\Support\Facades\Route;

/*
| Routes JSON de la messagerie et des appels, incluses deux fois :
| - par routes/web.php (session du site, prefixe /messagerie/api) ;
| - par routes/api.php (jeton Sanctum d'Android, prefixe /api/v1/messagerie).
| Le meme controleur sert les deux : un seul backend.
*/

Route::get('/limites', [MessagerieApiController::class, 'limites'])->name('limites');
Route::get('/conversations', [MessagerieApiController::class, 'conversations'])->name('conversations');
Route::get('/conversations/{commande}/messages', [MessagerieApiController::class, 'messages'])->name('messages');
Route::post('/conversations/{commande}/messages', [MessagerieApiController::class, 'envoyer'])
    ->middleware('throttle:40,1')
    ->name('envoyer');
Route::post('/conversations/{commande}/lu', [MessagerieApiController::class, 'lire'])->name('lire');
Route::post('/conversations/{commande}/epingle', [MessagerieApiController::class, 'epingler'])->name('epingler');
Route::patch('/messages/{message}', [MessagerieApiController::class, 'modifier'])
    ->middleware('throttle:30,1')
    ->name('modifier');
Route::get('/pieces/{piece}', [MessagerieApiController::class, 'piece'])->name('piece');

Route::get('/appels/configuration', [AppelController::class, 'configuration'])->name('appels.configuration');
Route::get('/appels/en-cours', [AppelController::class, 'enCours'])->name('appels.en-cours');
Route::post('/conversations/{commande}/appels', [AppelController::class, 'demarrer'])
    ->middleware('throttle:10,1')
    ->name('appels.demarrer');
Route::post('/appels/{appel}/accepter', [AppelController::class, 'accepter'])->name('appels.accepter');
Route::post('/appels/{appel}/refuser', [AppelController::class, 'refuser'])->name('appels.refuser');
Route::post('/appels/{appel}/raccrocher', [AppelController::class, 'raccrocher'])->name('appels.raccrocher');
Route::post('/appels/{appel}/signal', [AppelController::class, 'signal'])
    ->middleware('throttle:300,1')
    ->name('appels.signal');
