<?php

namespace App\Models;

use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    protected $table = 'services';

    /**
     * Lieu de réalisation de la prestation.
     *
     * @var list<string>
     */
    public const TYPES = ['salon', 'domicile'];

    protected $fillable = [
        'prestataire_id',
        'nom_service',
        'description',
        'image',
        'prix',
        'duree_minutes',
        'type_service',
    ];

    protected $casts = [
        'prix' => 'decimal:2',
        'duree_minutes' => 'integer',
    ];

    public function prestataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prestataire_id');
    }

    /**
     * Le catalogue est rattaché au prestataire via `prestataire_id`.
     *
     * Une commande reference la prestation par `service_id` (chantier 2) ; le
     * `nom_service` reste fige sur la commande pour l'historique.
     */
}
