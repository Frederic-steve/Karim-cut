<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rappel adresse au client pour un rendez-vous a venir.
 *
 * La ligne est l'historique de ce que le professionnel a reellement envoye :
 * le message y est conserve tel quel, compose par le serveur.
 */
class Relance extends Model
{
    protected $table = 'relances';

    protected $fillable = [
        'commande_id',
        'prestataire_id',
        'client_id',
        'date_rendez_vous',
        'message',
    ];

    protected $casts = [
        'date_rendez_vous' => 'date',
    ];

    /**
     * La reservation concernee par le rappel.
     */
    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class);
    }

    /**
     * Le client prevenu.
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    /**
     * Le professionnel a l'origine du rappel.
     */
    public function prestataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prestataire_id');
    }
}
