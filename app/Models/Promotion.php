<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Promotion d'un professionnel (spec §26).
 *
 * Le cahier des charges liste sept mecanismes : reduction en pourcentage,
 * reduction fixe, prestation offerte, promotion sur une periode, offre
 * nouveau client, offre anniversaire et offre heures creuses. Chaque mecanisme
 * est un `type` ; la valeur de la reduction est portee par `valeur`, dans
 * l'unite indiquee par `unite_valeur`.
 *
 * Deux colonnes portent l'identite de la promotion dans la commande :
 * `commandes.promotion_id` (la promotion utilisee) et `commandes.remise` (le
 * montant accorde). Le calcul de la remise est fait par
 * `App\Support\PromotionApplicabilite`, jamais par le navigateur.
 *
 * @property int $id
 * @property int $prestataire_id
 * @property string $type
 * @property string $titre
 * @property string|null $description
 * @property string $valeur
 * @property string $unite_valeur
 * @property int|null $service_id
 * @property Carbon|null $date_debut
 * @property Carbon|null $date_fin
 * @property string|null $heure_debut
 * @property string|null $heure_fin
 * @property array|null $jours
 * @property int|null $max_utilisations
 * @property int|null $max_utilisations_par_client
 * @property string|null $code
 * @property bool $actif
 */
class Promotion extends Model
{
    protected $table = 'promotions';

    /**
     * Reduction en pourcentage : la remise vaut `valeur` % du prix de la
     * prestation.
     */
    public const TYPE_REDUCTION_POURCENTAGE = 'reduction_pourcentage';

    /**
     * Reduction fixe : la remise vaut `valeur` francs CFA.
     */
    public const TYPE_REDUCTION_FIXE = 'reduction_fixe';

    /**
     * Prestation offerte : la prestation visee est offerte. La remise vaut
     * donc son prix entier.
     */
    public const TYPE_PRESTATION_OFFERTE = 'prestation_offerte';

    /**
     * Promotion sur une periode : la remise s'applique aux reservations
     * dont la date tombe dans la fenetre de validite.
     */
    public const TYPE_PROMOTION_PERIODE = 'promotion_periode';

    /**
     * Offre nouveau client : la remise s'applique a la premiere reservation
     * du client chez ce professionnel.
     */
    public const TYPE_OFFRE_NOUVEAU_CLIENT = 'offre_nouveau_client';

    /**
     * Offre anniversaire : la remise s'applique le jour anniversaire de la
     * premiere reservation du client chez ce professionnel.
     */
    public const TYPE_OFFRE_ANNIVERSAIRE = 'offre_anniversaire';

    /**
     * Offre heures creuses : la remise s'applique aux jours declares.
     */
    public const TYPE_OFFRE_HEURES_CREUSES = 'offre_heures_creuses';

    /**
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_REDUCTION_POURCENTAGE,
        self::TYPE_REDUCTION_FIXE,
        self::TYPE_PRESTATION_OFFERTE,
        self::TYPE_PROMOTION_PERIODE,
        self::TYPE_OFFRE_NOUVEAU_CLIENT,
        self::TYPE_OFFRE_ANNIVERSAIRE,
        self::TYPE_OFFRE_HEURES_CREUSES,
    ];

    /**
     * La valeur de la reduction est un pourcentage.
     */
    public const UNITE_POURCENTAGE = 'pourcentage';

    /**
     * La valeur de la reduction est un montant en francs CFA.
     */
    public const UNITE_MONTANT = 'montant';

    /**
     * @var list<string>
     */
    public const UNITES = [self::UNITE_POURCENTAGE, self::UNITE_MONTANT];

    /**
     * Types dont la valeur est un pourcentage.
     *
     * @var list<string>
     */
    public const TYPES_POURCENTAGE = [
        self::TYPE_REDUCTION_POURCENTAGE,
        self::TYPE_PROMOTION_PERIODE,
        self::TYPE_OFFRE_NOUVEAU_CLIENT,
        self::TYPE_OFFRE_ANNIVERSAIRE,
        self::TYPE_OFFRE_HEURES_CREUSES,
    ];

    /**
     * Types dont la valeur est un montant en francs CFA.
     *
     * @var list<string>
     */
    public const TYPES_MONTANT = [
        self::TYPE_REDUCTION_FIXE,
    ];

    /**
     * Types dont l'unite de la valeur est imposee par le type lui-meme.
     *
     * @var array<string, string>
     */
    public const UNITES_IMPOSEES = [
        self::TYPE_REDUCTION_POURCENTAGE => self::UNITE_POURCENTAGE,
        self::TYPE_REDUCTION_FIXE => self::UNITE_MONTANT,
    ];

    protected $fillable = [
        'prestataire_id',
        'type',
        'titre',
        'description',
        'valeur',
        'unite_valeur',
        'service_id',
        'date_debut',
        'date_fin',
        'heure_debut',
        'heure_fin',
        'jours',
        'max_utilisations',
        'max_utilisations_par_client',
        'code',
        'actif',
    ];

    protected $casts = [
        'valeur' => 'decimal:2',
        'date_debut' => 'date',
        'date_fin' => 'date',
        'jours' => 'array',
        'max_utilisations' => 'integer',
        'max_utilisations_par_client' => 'integer',
        'actif' => 'boolean',
    ];

    /**
     * Professionnel a l'origine de la promotion.
     */
    public function prestataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prestataire_id');
    }

    /**
     * Prestation visee (facultative).
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Reservations ayant utilise la promotion.
     */
    public function usages(): HasMany
    {
        return $this->hasMany(PromotionUsage::class);
    }

    /**
     * La promotion est-elle encore utilisable ?
     *
     * Une promotion desactivee par le professionnel ne peut plus etre
     * appliquee, meme si ses conditions restent remplies.
     */
    public function estActive(): bool
    {
        return (bool) $this->actif;
    }

    /**
     * Unite de la valeur de reduction attendue pour ce type.
     *
     * Deux types imposent leur unite (la reduction en pourcentage, la
     * reduction fixe) ; les autres laisse le professionnel choisir entre un
     * pourcentage et un montant.
     */
    public static function uniteParType(string $type): string
    {
        return self::UNITES_IMPOSEES[$type] ?? self::UNITE_POURCENTAGE;
    }
}
