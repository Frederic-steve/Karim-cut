<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model
{
    use HasFactory;

    public const TYPE_TEXTE = 'texte';

    public const TYPE_IMAGE = 'image';

    public const TYPE_VIDEO = 'video';

    public const TYPE_AUDIO = 'audio';

    protected $fillable = [
        'commande_id',
        'user_id',
        'type',
        'contenu',
        'lu_le',
        'modifie_le',
        'client_uuid',
    ];

    protected $casts = [
        'lu_le' => 'datetime',
        'modifie_le' => 'datetime',
    ];

    protected $attributes = [
        'type' => self::TYPE_TEXTE,
    ];

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function piecesJointes(): HasMany
    {
        return $this->hasMany(PieceJointe::class);
    }

    /**
     * L'auteur peut-il encore modifier ce message ? (texte seulement, dans le
     * delai configure)
     */
    public function modifiablePar(User $user): bool
    {
        return $this->user_id === $user->id
            && $this->contenu !== null
            && $this->created_at !== null
            && $this->created_at->gt(now()->subMinutes((int) config('messagerie.modification_minutes', 15)));
    }
}
