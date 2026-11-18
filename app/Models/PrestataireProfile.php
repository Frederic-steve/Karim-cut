<?php

namespace App\Models;

use Database\Factories\PrestataireProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrestataireProfile extends Model
{
    /** @use HasFactory<PrestataireProfileFactory> */
    use HasFactory;

    protected $table = 'prestataires_profiles';

    /**
     * Statuts de validation du profil professionnel.
     *
     * @var list<string>
     */
    public const STATUTS_VALIDATION = ['en_attente', 'valide', 'refuse'];

    protected $fillable = [
        'user_id',
        'nom_salon',
        'type_professionnel',
        'ville',
        'quartier',
        'adresse_salon',
        'telephone_salon',
        'bio',
        'photo_vitrine',
        'photos',
        'accepte_domicile',
        'statut_validation',
    ];

    protected $casts = [
        'photos' => 'array',
        'accepte_domicile' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'prestataire_id', 'user_id');
    }
}
