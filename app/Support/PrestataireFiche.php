<?php

namespace App\Support;

use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Construction de la fiche publique d'un prestataire.
 *
 * Source unique de verite : la page publique (Client/PrestataireProfil) et
 * l'apercu prive de l'espace prestataire doivent exposer exactement les memes
 * donnees, sans divergence possible entre les deux.
 */
class PrestataireFiche
{
    public static function payload(User $prestataire): array
    {
        $profile = $prestataire->prestataireProfile;
        $note = NoteAvis::pourPrestataire($prestataire->id);

        return [
            'id' => $prestataire->id,
            'nom' => $profile?->nom_salon ?? $prestataire->name,
            'type_professionnel' => $profile?->type_professionnel,
            'ville' => $profile?->ville ?? $prestataire->adresse ?? 'Douala',
            'quartier' => $profile?->quartier,
            'adresse_salon' => $profile?->adresse_salon,
            'telephone_salon' => $profile?->telephone_salon ?? $prestataire->phone,
            'accepte_domicile' => (bool) $profile?->accepte_domicile,
            'photo_vitrine' => self::photoUrl($profile?->photo_vitrine),
            'photos' => collect($profile?->photos ?? [])
                ->filter(fn ($path) => is_string($path) && $path !== '')
                ->map(fn (string $path) => self::photoUrl($path))
                ->filter()
                ->values()
                ->all(),
            'bio' => $profile?->bio ?? 'Salon de beauté et coiffure premium.',
            'note' => $note['note'],
            'nombre_avis' => $note['nombre'],
            'avis' => self::avis($prestataire->id),
            'services' => $prestataire->services->map(function ($service) {
                return [
                    'id' => $service->id,
                    'nom' => $service->nom_service,
                    'description' => $service->description ?? 'Prestation premium proposée par le professionnel.',
                    'prix' => (float) $service->prix,
                    'duree' => $service->duree_minutes . ' min',
                    'type' => $service->type_service,
                ];
            })->all(),
        ];
    }

    public static function photoUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return Str::startsWith($path, ['http://', 'https://'])
            ? $path
            : asset('storage/' . ltrim($path, '/'));
    }

    /**
     * Derniers avis clients publies sur la fiche du professionnel.
     */
    private static function avis(int $prestataireId): array
    {
        return Review::query()
            ->with('client')
            ->where('prestataire_id', $prestataireId)
            ->whereNotNull('commentaire')
            ->where('commentaire', '!=', '')
            ->latest()
            ->take(10)
            ->get()
            ->map(fn (Review $avis) => [
                'id' => $avis->id,
                'auteur' => $avis->client?->name ?? 'Client KARIM CUT',
                'note' => (int) $avis->note,
                'commentaire' => $avis->commentaire,
                'date' => Libelle::date($avis->created_at),
            ])
            ->all();
    }
}
