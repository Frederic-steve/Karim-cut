<?php

namespace App\Models;

use Database\Factories\CommandeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Commande extends Model
{
    /** @use HasFactory<CommandeFactory> */
    use HasFactory;

    protected $table = 'commandes';

    /**
     * Statuts possibles d'une commande.
     */
    public const STATUT_EN_ATTENTE = 'en_attente';

    public const STATUT_CONFIRMEE = 'confirmee';

    public const STATUT_REFUSEE = 'refusee';

    public const STATUT_ANNULEE = 'annulee';

    public const STATUT_TERMINEE = 'terminee';

    public const STATUT_NO_SHOW = 'no_show';

    /**
     * @var list<string>
     */
    public const STATUTS = [
        self::STATUT_EN_ATTENTE,
        self::STATUT_CONFIRMEE,
        self::STATUT_REFUSEE,
        self::STATUT_ANNULEE,
        self::STATUT_TERMINEE,
        self::STATUT_NO_SHOW,
    ];

    /**
     * Transitions de statut autorisees.
     *
     * Toute ecriture de statut passe par cette table : une commande
     * annulee, refusee ou terminee ne peut plus changer d'etat.
     *
     * @var array<string, list<string>>
     */
    public const TRANSITIONS = [
        self::STATUT_EN_ATTENTE => [
            self::STATUT_CONFIRMEE,
            self::STATUT_REFUSEE,
            self::STATUT_ANNULEE,
        ],
        self::STATUT_CONFIRMEE => [
            self::STATUT_TERMINEE,
            self::STATUT_NO_SHOW,
            self::STATUT_ANNULEE,
        ],
        self::STATUT_REFUSEE => [],
        self::STATUT_ANNULEE => [],
        self::STATUT_TERMINEE => [],
        self::STATUT_NO_SHOW => [],
    ];

    /**
     * La commande peut-elle recevoir un paiement ?
     *
     * Une commande annulee ou refusee n'est plus payable : ces statuts ne
     * doivent jamais etre ecrases par un enregistrement de paiement.
     */
    public function peutEtrePayee(): bool
    {
        return in_array($this->statut, [
            self::STATUT_EN_ATTENTE,
            self::STATUT_CONFIRMEE,
            self::STATUT_TERMINEE,
        ], true);
    }

    /**
     * Le passage au statut demande est-il autorise ?
     */
    public function transitionAutorisee(string $nouveauStatut): bool
    {
        return in_array($nouveauStatut, self::TRANSITIONS[$this->statut] ?? [], true);
    }

    /**
     * Statuts vers lesquels la commande peut encore evoluer.
     *
     * @return list<string>
     */
    public function statutsAutorises(): array
    {
        return self::TRANSITIONS[$this->statut] ?? [];
    }

    protected $fillable = [
        'client_id',
        'prestataire_id',
        'employee_id',
        'service_id',
        'service_variant_id',
        'nom_service',
        'nom_variante',
        'duree_minutes',
        'lieu_prestation',
        'adresse_rendez_vous',
        'montant',
        'frais_deplacement',
        'montant_total',
        'promotion_id',
        'remise',
        'commission_plateforme',
        'taux_commission',
        'date_rendez_vous',
        'statut',
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'frais_deplacement' => 'decimal:2',
        'montant_total' => 'decimal:2',
        'remise' => 'decimal:2',
        'commission_plateforme' => 'decimal:2',
        'taux_commission' => 'decimal:2',
        'date_rendez_vous' => 'datetime',
        'duree_minutes' => 'integer',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function prestataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prestataire_id');
    }

    /**
     * Employe du salon charge de la prestation (spec §13).
     *
     * Nullable : une reservation peut etre faite sans employer designe.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Prestation reservee (nullable : les commandes anterieures a la
     * reservation du service n'ont pas de service rattache).
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Variante reservee (spec §7) : nullable, les commandes anterieures a
     * cette evolution restent valides.
     */
    public function serviceVariant(): BelongsTo
    {
        return $this->belongsTo(ServiceVariant::class);
    }

    /**
     * Promotion appliquee a la commande (spec §26).
     *
     * Nullable : les commandes anterieures n'en portent aucune.
     */
    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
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
