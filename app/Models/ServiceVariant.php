<?php

namespace App\Models;

use Database\Factories\ServiceVariantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Variante de prestation (spec §7).
 *
 * Une prestation peut proposer plusieurs variantes (taille, longueur,
 * complexite) : chacune a son propre prix et sa propre duree. La variante
 * retenue par le client est figee sur la commande.
 */
class ServiceVariant extends Model
{
    /** @use HasFactory<ServiceVariantFactory> */
    use HasFactory;

    protected $table = 'service_variants';

    protected $fillable = [
        'service_id',
        'nom',
        'description',
        'prix',
        'duree_minutes',
        'actif',
    ];

    protected $casts = [
        'prix' => 'decimal:2',
        'duree_minutes' => 'integer',
        'actif' => 'boolean',
    ];

    /**
     * La prestation dont la variante fait partie.
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Reservations realisees avec cette variante.
     */
    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class, 'service_variant_id');
    }

    /**
     * La variante est-elle proposable a la reservation ?
     */
    public function estActive(): bool
    {
        return (bool) $this->actif;
    }
}
