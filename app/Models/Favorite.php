<?php

namespace App\Models;

use Database\Factories\FavoriteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Favori d'un client pour un professionnel (spec §33).
 *
 * La paire (client, professionnel) est unique : le meme professionnel ne
 * peut pas etre mis en favori deux fois.
 */
class Favorite extends Model
{
    /** @use HasFactory<FavoriteFactory> */
    use HasFactory;

    protected $table = 'favorites';

    protected $fillable = [
        'user_id',
        'prestataire_id',
    ];

    /**
     * Client qui a mis le professionnel en favori.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Professionnel mis en favori.
     */
    public function prestataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prestataire_id');
    }
}
