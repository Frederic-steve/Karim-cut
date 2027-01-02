<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Appel audio entre les deux participants d'une conversation.
 */
class Appel extends Model
{
    public const SONNE = 'sonne';

    public const EN_COURS = 'en_cours';

    public const TERMINE = 'termine';

    public const REFUSE = 'refuse';

    public const MANQUE = 'manque';

    public const ANNULE = 'annule';

    /** Statuts d'un appel encore vivant. */
    public const ACTIFS = [self::SONNE, self::EN_COURS];

    protected $fillable = [
        'commande_id',
        'appelant_id',
        'appele_id',
        'statut',
        'decroche_le',
        'termine_le',
        'duree_secondes',
    ];

    protected $casts = [
        'decroche_le' => 'datetime',
        'termine_le' => 'datetime',
        'duree_secondes' => 'integer',
    ];

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class);
    }

    public function appelant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'appelant_id');
    }

    public function appele(): BelongsTo
    {
        return $this->belongsTo(User::class, 'appele_id');
    }

    public function participe(User $user): bool
    {
        return $user->id === $this->appelant_id || $user->id === $this->appele_id;
    }

    public function interlocuteurDe(User $user): ?User
    {
        return $user->id === $this->appelant_id ? $this->appele : $this->appelant;
    }

    /** Termine l'appel avec un statut final et sa duree reelle. */
    public function terminer(string $statut): void
    {
        $this->update([
            'statut' => $statut,
            'termine_le' => now(),
            'duree_secondes' => $this->decroche_le ? max(0, (int) $this->decroche_le->diffInSeconds(now())) : null,
        ]);
    }
}
