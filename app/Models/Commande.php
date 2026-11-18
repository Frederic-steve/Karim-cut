<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Commande extends Model
{
    /** @use HasFactory<\Database\Factories\CommandeFactory> */
    use HasFactory;

    protected $table = 'commandes';

    /**
     * Statuts possibles d'une commande.
     *
     * @var list<string>
     */
    public const STATUTS = [
        'en_attente',
        'confirmee',
        'annulee',
        'terminee',
    ];

    /**
     * Transitions de statut autorisees.
     *
     * Toute ecriture de statut passe par cette table : une commande
     * annulee ou terminee ne peut plus changer d'etat.
     *
     * @var array<string, list<string>>
     */
    public const TRANSITIONS = [
        'en_attente' => ['confirmee', 'annulee'],
        'confirmee' => ['terminee', 'annulee'],
        'terminee' => [],
        'annulee' => [],
    ];

    /**
     * La commande peut-elle recevoir un paiement ?
     *
     * Une commande annulee n'est plus payable : le statut « annulee » ne doit
     * jamais etre ecrase par un enregistrement de paiement.
     */
    public function peutEtrePayee(): bool
    {
        return $this->statut !== 'annulee';
    }

    /**
     * Le passage au statut demande est-il autorise ?
     */
    public function transitionAutorisee(string $nouveauStatut): bool
    {
        return in_array($nouveauStatut, self::TRANSITIONS[$this->statut] ?? [], true);
    }

    protected $fillable = [
        'client_id',
        'prestataire_id',
        'nom_service',
        'lieu_prestation',
        'adresse_rendez_vous',
        'montant',
        'frais_deplacement',
        'montant_total',
        'commission_plateforme',
        'date_rendez_vous',
        'statut',
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'frais_deplacement' => 'decimal:2',
        'montant_total' => 'decimal:2',
        'commission_plateforme' => 'decimal:2',
        'date_rendez_vous' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function prestataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prestataire_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function paiement(): HasOne
    {
        return $this->hasOne(Paiement::class);
    }

    public function avis(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }
}
