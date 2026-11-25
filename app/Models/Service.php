<?php

namespace App\Models;

use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    protected $table = 'services';

    /**
     * Lieu de realisation de la prestation.
     *
     * @var list<string>
     */
    public const TYPES = ['salon', 'domicile'];

    /**
     * Statuts possibles d'une prestation (spec §6 : actif / inactif).
     *
     * @var list<string>
     */
    public const STATUTS = ['actif', 'inactif'];

    /**
     * Une prestation inactiveme reste dans le catalogue du professionnel mais
     * n'est plus proposee aux clients.
     */
    public const STATUT_ACTIF = 'actif';

    protected $fillable = [
        'prestataire_id',
        'nom_service',
        'description',
        'image',
        'prix',
        'duree_minutes',
        'type_service',
        'category_id',
        'statut',
    ];

    protected $casts = [
        'prix' => 'decimal:2',
        'duree_minutes' => 'integer',
        'statut' => 'string',
    ];

    public function prestataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prestataire_id');
    }

    /**
     * Categorie de la prestation (spec §6) : taxonomie globale de la
     * plateforme, geree par le Super Admin.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Categorie::class, 'category_id');
    }

    /**
     * Variantes proposees pour cette prestation (spec §7).
     */
    public function variantes(): HasMany
    {
        return $this->hasMany(ServiceVariant::class, 'service_id');
    }

    /**
     * Variantes actives : seules celles-ci sont proposables a la reservation.
     */
    public function variantesActives(): HasMany
    {
        return $this->hasMany(ServiceVariant::class, 'service_id')->where('actif', true);
    }

    /**
     * La prestation est-elle proposee aux clients ?
     */
    public function estActive(): bool
    {
        return $this->statut === self::STATUT_ACTIF;
    }
}
