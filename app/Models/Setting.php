<?php

namespace App\Models;

use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    protected $table = 'settings';

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Lit la valeur d'un réglage, ou la valeur par défaut si le réglage n'existe pas.
     */
    public static function valueFor(string $key, mixed $default = null): mixed
    {
        $setting = static::query()->where('key', $key)->first();

        return $setting?->value ?? $default;
    }

    /**
     * Lit un reglage numerique.
     *
     * La colonne `value` est un texte : le reglage est donc lu comme un
     * nombre, et non compare comme une chaine (« 5 » et « 5.00 » sont le
     * meme reglage).
     */
    public static function numericFor(string $key, float $default = 0.0): float
    {
        $valeur = static::valueFor($key);

        if ($valeur === null || $valeur === '') {
            return $default;
        }

        return is_numeric($valeur) ? (float) $valeur : $default;
    }
}
