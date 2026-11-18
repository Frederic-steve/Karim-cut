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
     * Le catalogue est rattaché au prestataire via `prestataire_id` ; `commandes` ne référence
     * pas la prestation (seul `nom_service` est recopié en texte sur la commande).
     * La relation `commandes` sera rétablie sur `service_id` au chantier 2.
     */
}
