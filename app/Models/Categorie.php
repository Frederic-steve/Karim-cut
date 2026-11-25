<?php

namespace App\Models;

use Database\Factories\CategorieFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Categorie de prestation (spec §6).
 *
 * La taxonomie est globale a la plateforme : elle est geree par le Super
 * Admin (spec §2.1) et proposee aux professionnels dans leur formulaire de
 * prestation. Une categorie peut etre desactivee sans etre supprimee :
 * les prestations qui la portent restent lisibles.
 */
class Categorie extends Model
{
    /** @use HasFactory<CategorieFactory> */
    use HasFactory;

    protected $table = 'categories';

    protected $fillable = [
        'nom',
        'description',
        'actif',
        'ordre',
    ];

    protected $casts = [
        'actif' => 'boolean',
        'ordre' => 'integer',
    ];

    /**
     * Prestations rattachees a la categorie.
     */
    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'category_id');
    }

    /**
     * La categorie est-elle proposee aux professionnels ?
     */
    public function estActive(): bool
    {
        return (bool) $this->actif;
    }
}
