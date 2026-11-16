<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Disponibilite extends Model
{
    protected $fillable = [
        'prestataire_id',
        'jour_semaine',
        'ouvert',
        'heure_debut',
        'heure_fin',
    ];

    protected $casts = [
        'jour_semaine' => 'integer',
        'ouvert' => 'boolean',
    ];

    public function prestataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prestataire_id');
    }
}
