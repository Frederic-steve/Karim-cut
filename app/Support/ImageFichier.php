<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Traitement des images televersees (fiches de salon, prestations).
 *
 * Source unique pour :
 * - la liste blanche des types MIME acceptes ;
 * - la verification du type MIME **reel** (signature du fichier) ;
 * - la construction de l'URL publique d'une image stockee ;
 * - la suppression d'un fichier devenu inutile.
 *
 * La regle de validation Laravel porte sur l'extension devinee : le controle
 * MIME reel porte sur le contenu. Un fichier renomme (par exemple un script)
 * est refuse.
 */
class ImageFichier
{
    /**
     * Types MIME acceptes pour les images televersees.
     *
     * @var list<string>
     */
    public const MIME_IMAGES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    /**
     * Verifie le type MIME reel d'une image televersee.
     *
     * @throws ValidationException si le fichier n'est pas une image decodable
     */
    public static function verifier(UploadedFile $fichier, string $champ): void
    {
        $mime = (string) $fichier->getMimeType();
        $dimensions = @getimagesize($fichier->getRealPath());

        if (! in_array($mime, self::MIME_IMAGES, true) || $dimensions === false) {
            throw ValidationException::withMessages([
                $champ => 'Le fichier envoyé n’est pas une image valide (JPEG, PNG ou WebP uniquement).',
            ]);
        }
    }

    /**
     * URL publique d'une image stockee sur le disque `public`.
     */
    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return Str::startsWith($path, ['http://', 'https://'])
            ? $path
            : asset('storage/'.ltrim($path, '/'));
    }

    /**
     * Supprime une image stockee (fichier devenu inutile).
     */
    public static function supprimer(?string $path): void
    {
        if ($path && ! Str::startsWith($path, ['http://', 'https://'])) {
            Storage::disk('public')->delete($path);
        }
    }
}
