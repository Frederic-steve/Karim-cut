<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Paiement automatique d'un abonnement par Mobile Money.
 */
class PaiementAbonnement extends Model
{
    public const STATUT_EN_ATTENTE = 'en_attente';

    public const STATUT_REUSSI = 'reussi';

    public const STATUT_ECHOUE = 'echoue';

    protected $table = 'paiements_abonnement';

    protected $fillable = [
        'abonnement_id',
        'prestataire_id',
        'operateur',
        'numero_masque',
        'montant',
        'reference',
        'reference_fournisseur',
        'statut',
        'confirme_le',
    ];

    protected $casts = [
        'montant' => 'integer',
        'confirme_le' => 'datetime',
    ];

    public function abonnement(): BelongsTo
    {
        return $this->belongsTo(Abonnement::class);
    }

    public function prestataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prestataire_id');
    }
}
