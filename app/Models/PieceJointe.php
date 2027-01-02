<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Photo, video ou message vocal d'une conversation.
 *
 * Le fichier est range sur le disque prive (`local`) : il n'a pas d'adresse
 * publique et n'est servi qu'aux participants de la conversation.
 */
class PieceJointe extends Model
{
    protected $table = 'message_pieces_jointes';

    protected $fillable = [
        'message_id',
        'type',
        'chemin',
        'mime',
        'taille',
        'duree_secondes',
        'largeur',
        'hauteur',
        'nom_original',
    ];

    protected $casts = [
        'taille' => 'integer',
        'duree_secondes' => 'integer',
        'largeur' => 'integer',
        'hauteur' => 'integer',
    ];

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }
}
