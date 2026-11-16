<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Paiement extends Model
{
    /** @use HasFactory<\Database\Factories\PaiementFactory> */
    use HasFactory;

    protected $table = 'paiements';

    protected $fillable = [
        'commande_id',
        'client_id',
        'prestataire_id',
        'montant',
        'commission',
        'montant_net',
        'moyen_paiement',
        'statut',
        'reference',
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'commission' => 'decimal:2',
        'montant_net' => 'decimal:2',
    ];

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function prestataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prestataire_id');
    }
}
