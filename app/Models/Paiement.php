<?php

namespace App\Models;

use Database\Factories\PaiementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Paiement extends Model
{
    /** @use HasFactory<PaiementFactory> */
    use HasFactory;

    protected $table = 'paiements';

    /**
     * Moyens de paiement acceptes.
     *
     * Liste blanche appliquee cote serveur : le navigateur ne peut pas
     * enregistrer un moyen de paiement arbitraire.
     *
     * @var list<string>
     */
    public const MOYENS_PAIEMENT = [
        'mobile_money',
        'orange_money',
        'mtn_momo',
        'cash',
        'especes',
        'virement',
        'carte',
    ];

    /**
     * Statut d'un paiement encaisse.
     *
     * Positionne par le serveur uniquement : le navigateur ne declare jamais
     * lui-meme l'etat d'un paiement.
     */
    public const STATUT_PAYE = 'payé';

    /**
     * Statut d'un paiement enregistre mais non encaisse.
     */
    public const STATUT_EN_ATTENTE = 'en_attente';

    /**
     * Statuts ecrits par l'application.
     *
     * @var list<string>
     */
    public const STATUTS = [
        self::STATUT_EN_ATTENTE,
        self::STATUT_PAYE,
    ];

    /**
     * Variantes historiques rencontrees en base (« payé », « paye », « paid »).
     *
     * Les anciennes versions de l'application ecrivaient le statut du
     * paiement depuis le navigateur : la base contient donc des libelles
     * parasites. Ils sont acceptes **en lecture** pour ne pas reecrire
     * l'historique, mais plus aucun code n'ecrit ces variantes.
     *
     * @var list<string>
     */
    public const STATUTS_PAYES = ['payé', 'paye', 'paid'];

    /**
     * Canal de collecte du paiement.
     *
     * `direct` : le client a paye directement le professionnel.
     * `collecteur` : le client a paye le numero de collecte de la plateforme,
     * la commission est prelevee et le net est reverse au professionnel.
     */
    public const CANAL_DIRECT = 'direct';

    public const CANAL_COLLECTEUR = 'collecteur';

    /**
     * @var list<string>
     */
    public const CANAUX = [
        self::CANAL_DIRECT,
        self::CANAL_COLLECTEUR,
    ];

    /**
     * Le paiement a-t-il ete encaisse ?
     */
    public function estEncaisse(): bool
    {
        return in_array($this->statut, self::STATUTS_PAYES, true);
    }

    /**
     * Le paiement est-il passe par le collecteur de la plateforme ?
     */
    public function estCollectePlateforme(): bool
    {
        return $this->canal === self::CANAL_COLLECTEUR;
    }

    protected $fillable = [
        'commande_id',
        'client_id',
        'prestataire_id',
        'montant',
        'commission',
        'montant_net',
        'moyen_paiement',
        'canal',
        'statut',
        'reference',
        // Reference de la transaction chez l'operateur Mobile Money, saisie
        // par le client lorsqu'il regle via le collecteur de la plateforme.
        'reference_transaction',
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

    /**
     * Reversement du montant net vers le professionnel (canal collecteur).
     */
    public function virement(): HasOne
    {
        return $this->hasOne(Virement::class);
    }
}
