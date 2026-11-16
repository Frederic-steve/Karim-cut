<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Commande extends Model
{
    /** @use HasFactory<\Database\Factories\CommandeFactory> */
    use HasFactory;

    protected $table = 'commandes';

    /**
     * Statuts possibles d'une commande.
     *
     * @var list<string>
     */
    public const STATUTS = [
        'en_attente',
        'confirmee',
        'annulee',
        'terminee',
    ];

    protected $fillable = [
        'client_id',
        'prestataire_id',
        'nom_service',
        'lieu_prestation',
        'adresse_rendez_vous',
        'montant',
        'frais_deplacement',
        'montant_total',
        'commission_plateforme',
        'date_rendez_vous',
        'statut',
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'frais_deplacement' => 'decimal:2',
        'montant_total' => 'decimal:2',
        'commission_plateforme' => 'decimal:2',
        'date_rendez_vous' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function prestataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prestataire_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function paiement(): HasOne
    {
        return $this->hasOne(Paiement::class);
    }

    public function avis(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }
}
