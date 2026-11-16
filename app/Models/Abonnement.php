<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Abonnement extends Model
{
    /** @use HasFactory<\Database\Factories\AbonnementFactory> */
    use HasFactory;

    protected $fillable = [
        'prestataire_id',
        'offre',
        'montant',
        'statut',
        'moyen_paiement',
        'reference_paiement',
        'valide_par',
        'debut',
        'fin',
    ];

    protected $casts = [
        'montant' => 'integer',
        'debut' => 'datetime',
        'fin' => 'datetime',
    ];

    public function prestataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prestataire_id');
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par');
    }
}
