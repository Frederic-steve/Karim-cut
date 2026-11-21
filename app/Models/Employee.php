<?php

namespace App\Models;

use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Employe d'un salon (spec §8).
 *
 * Un employe appartient a un professionnel (le salon) et peut disposer d'un
 * compte de connexion de role `employe`. Les prestations qu'il est autorise a
 * realiser sont portees par le pivot `employee_services`.
 */
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    protected $table = 'employees';

    /**
     * Statuts possibles d'un employe.
     *
     * @var list<string>
     */
    public const STATUTS = ['actif', 'inactif'];

    protected $fillable = [
        'prestataire_id',
        'user_id',
        'nom',
        'poste',
        'telephone',
        'photo',
        'statut',
    ];

    protected $casts = [
        'statut' => 'string',
    ];

    /**
     * Le professionnel qui emploie la personne.
     */
    public function prestataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prestataire_id');
    }

    /**
     * Le compte de connexion de l'employe (role `employe`), facultatif.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Prestations que l'employe est autorise a realiser.
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'employee_services')->withTimestamps();
    }

    /**
     * Reservations confiees a l'employe.
     */
    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class, 'employee_id');
    }

    /**
     * L'employe est-il actif ?
     */
    public function estActif(): bool
    {
        return $this->statut === self::STATUTS[0];
    }

    /**
     * L'employe est-il autorise a realiser cette prestation ?
     *
     * Un employe sans restriction declaree est autorise pour toutes les
     * prestations du salon : la liste des prestations autorisees est un
     * filtre, pas une liste blanche obligatoire.
     */
    public function estAutorisePour(Service $service): bool
    {
        $autorisees = $this->services()->pluck('services.id');

        if ($autorisees->isEmpty()) {
            return true;
        }

        return $autorisees->contains($service->id);
    }
}
