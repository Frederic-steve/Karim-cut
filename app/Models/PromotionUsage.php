<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Trace d'utilisation d'une promotion (spec §26, §32).
 *
 * Une ligne est ecrite pour chaque reservation qui applique une promotion.
 * C'est ce tableau qui permet de verifier les plafonds
 * (`max_utilisations`, `max_utilisations_par_client`) et de mesurer l'effet
 * reel d'une promotion.
 *
 * @property int $id
 * @property int $promotion_id
 * @property int $commande_id
 * @property int $client_id
 * @property string $remise
 */
class PromotionUsage extends Model
{
    protected $table = 'promotion_usages';

    protected $fillable = [
        'promotion_id',
        'commande_id',
        'client_id',
        'remise',
    ];

    protected $casts = [
        'remise' => 'decimal:2',
    ];

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }
}
