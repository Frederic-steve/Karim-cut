<?php

namespace App\Support;

use App\Models\Review;
use App\Models\User;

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

        // Seules les prestations actives sont visibles par les clients
        // (spec §6) : une prestation inactive reste dans le catalogue du
        // professionnel mais n'est plus proposee.
        $services = $prestataire->services()
            ->where('statut', 'actif')
            ->with(['category', 'variantes' => fn ($query) => $query->where('actif', true)])
            ->get();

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
            'services' => $services->map(function ($service) {
                return [
                    'id' => $service->id,
                    'nom' => $service->nom_service,
                    'description' => $service->description ?? 'Prestation premium proposée par le professionnel.',
                    'image' => ImageFichier::url($service->image),
                    'prix' => (float) $service->prix,
                    'duree' => $service->duree_minutes.' min',
                    'type' => $service->type_service,
                    // Categorie de la prestation (spec §6).
                    'categorie' => $service->category?->nom,
                    // Variantes proposees (spec §7).
                    'variantes' => $service->variantes->map(fn ($variante) => [
                        'id' => $variante->id,
                        'nom' => $variante->nom,
                        'description' => $variante->description,
                        'prix' => (float) $variante->prix,
                        'duree' => $variante->duree_minutes.' min',
                    ])->all(),
                ];
            })->all(),
        ];
    }

    public static function photoUrl(?string $path): ?string
    {
        return ImageFichier::url($path);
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
