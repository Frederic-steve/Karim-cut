<?php

namespace App\Models;

use App\Notifications\VerificationAdresseEmail;
use Database\Factories\UserFactory;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\HasApiTokens;
use Throwable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, MustVerifyEmailTrait, Notifiable;

    /**
     * Rôles applicatifs.
     *
     * @var list<string>
     */
    public const ROLES = ['client', 'prestataire', 'employe', 'admin', 'super_admin'];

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

    /**
     * Favoris du client (spec §33).
     */
    public function favoris(): HasMany
    {
        return $this->hasMany(Favorite::class, 'user_id');
    }

    /**
     * Nombre de clients ayant mis ce professionnel en favori.
     */
    public function favorisRecus(): HasMany
    {
        return $this->hasMany(Favorite::class, 'prestataire_id');
    }

    /**
     * Employes du salon (spec §8).
     */
    public function employes(): HasMany
    {
        return $this->hasMany(Employee::class, 'prestataire_id');
    }

    /**
     * Fiche employe liee a ce compte de connexion (role `employe`).
     */
    public function ficheEmploye(): HasOne
    {
        return $this->hasOne(Employee::class, 'user_id');
    }

    /**
     * Envoi de l'e-mail de verification tolerant aux pannes du transport.
     *
     * Un serveur SMTP indisponible ne doit pas empecher la creation du
     * compte : l'utilisateur peut redemander l'e-mail de verification depuis
     * l'ecran de connexion.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->envoyerEmailVerification();
    }

    /**
     * Envoie l'e-mail de verification et dit s'il est parti.
     *
     * L'echec est journalise sans etre remonte : l'appelant decide du message
     * a montrer (le renvoi depuis la page de verification affiche une erreur
     * au lieu d'annoncer un envoi qui n'a pas eu lieu).
     */
    public function envoyerEmailVerification(): bool
    {
        try {
            $this->notify(new VerificationAdresseEmail);

            return true;
        } catch (Throwable $exception) {
            Log::warning('E-mail de verification non delivree', [
                'user_id' => $this->id,
                'erreur' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
