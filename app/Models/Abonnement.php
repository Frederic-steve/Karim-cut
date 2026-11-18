<?php

namespace App\Models;

use Database\Factories\AbonnementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Abonnement extends Model
{
    /** @use HasFactory<AbonnementFactory> */
    use HasFactory;

    /**
     * Statuts d'un abonnement.
     */
    public const STATUT_EN_ATTENTE = 'en_attente';

    public const STATUT_ACTIF = 'actif';

    public const STATUT_REFUSE = 'refuse';

    public const STATUT_EXPIRE = 'expire';

    /**
     * @var list<string>
     */
    public const STATUTS = [
        self::STATUT_EN_ATTENTE,
        self::STATUT_ACTIF,
        self::STATUT_REFUSE,
        self::STATUT_EXPIRE,
    ];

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

    /**
     * L'abonnement est-il echu ?
     *
     * Un abonnement dont la date de fin est passee reste « actif » en base
     * tant que la tache d'expiration ne l'a pas mis a jour.
     */
    public function estExpire(): bool
    {
        return $this->statut === self::STATUT_ACTIF
            && $this->fin !== null
            && $this->fin->isPast();
    }
}
