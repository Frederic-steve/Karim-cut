<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Reversement du montant net d'un paiement vers le professionnel.
 *
 * cree automatiquement lorsqu'un client regle sa commande via le numero
 * collecteur de la plateforme : la commission est prelevee par la plateforme
 * et le solde est reverse au compte Mobile Money du professionnel.
 *
 * Le statut suit deux etats : `a_virer` (ordre de transfert emis, argent
 * pas encore envoye) et `vire` (transfert effectue et confirme).
 */
class Virement extends Model
{
    protected $table = 'virements';

    /**
     * Ordre de reversement emis, transfert non encore execute.
     */
    public const STATUT_A_VIRER = 'a_virer';

    /**
     * Transfert effectue vers le compte du professionnel.
     */
    public const STATUT_VIRE = 'vire';

    /**
     * @var list<string>
     */
    public const STATUTS = [
        self::STATUT_A_VIRER,
        self::STATUT_VIRE,
    ];

    protected $fillable = [
        'paiement_id',
        'prestataire_id',
        'montant',
        'commission',
        'numero_destinataire',
        'statut',
        'reference',
        'date_virement',
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'commission' => 'decimal:2',
        'date_virement' => 'datetime',
    ];

    public function paiement(): BelongsTo
    {
        return $this->belongsTo(Paiement::class);
    }

    public function prestataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prestataire_id');
    }

    /**
     * Le transfert a-t-il ete effectue ?
     */
    public function estVire(): bool
    {
        return $this->statut === self::STATUT_VIRE;
    }
}
