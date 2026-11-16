<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, MustVerifyEmailTrait;

    /**
     * Rôles applicatifs.
     *
     * @var list<string>
     */
    public const ROLES = ['client', 'prestataire', 'admin', 'super_admin'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'adresse',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Valeurs par défaut des attributs, alignées sur les valeurs par défaut des colonnes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'client',
        'actif' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'actif' => 'boolean',
        ];
    }

    /**
     * Profil professionnel du prestataire (un seul par compte).
     */
    public function prestataireProfile(): HasOne
    {
        return $this->hasOne(PrestataireProfile::class);
    }

    /**
     * Catalogue de prestations du prestataire.
     */
    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'prestataire_id');
    }

    /**
     * Commandes passées par le client.
     */
    public function commandesClient(): HasMany
    {
        return $this->hasMany(Commande::class, 'client_id');
    }

    /**
     * Commandes reçues par le prestataire.
     */
    public function commandesPrestataire(): HasMany
    {
        return $this->hasMany(Commande::class, 'prestataire_id');
    }

    /**
     * Paiements encaissés par le prestataire.
     */
    public function paiementsRecus(): HasMany
    {
        return $this->hasMany(Paiement::class, 'prestataire_id');
    }

    /**
     * Abonnements souscrits par le prestataire.
     */
    public function abonnements(): HasMany
    {
        return $this->hasMany(Abonnement::class, 'prestataire_id');
    }

    /**
     * Planning hebdomadaire du prestataire.
     */
    public function disponibilites(): HasMany
    {
        return $this->hasMany(Disponibilite::class, 'prestataire_id');
    }
}
