<?php

namespace App\Support;

use App\Models\Review;

/**
 * Aggregation des notes et avis clients.
 *
 * La note affichee sur les fiches et les cartes provient toujours des avis
 * reels : aucune valeur n'est plus codee en dur dans le backend ou le front.
 */
class NoteAvis
{
    /**
     * Note moyenne et nombre d'avis pour un prestataire donne.
     *
     * @return array{note: string|null, nombre: int}
     */
    public static function pourPrestataire(int $prestataireId): array
    {
        $stats = Review::where('prestataire_id', $prestataireId)
            ->selectRaw('COUNT(*) as total, AVG(note) as moyenne')
            ->first();

        return [
            'note' => self::formater($stats?->moyenne),
            'nombre' => (int) ($stats?->total ?? 0),
        ];
    }

    /**
     * Notes moyennes de plusieurs prestataires en une seule requete.
     *
     * @param  array<int>  $prestataireIds
     * @return \Illuminate\Support\Collection<string, array{note: string|null, nombre: int}>
     */
    public static function parPrestataires(array $prestataireIds): \Illuminate\Support\Collection
    {
        if ($prestataireIds === []) {
            return collect();
        }

        return Review::whereIn('prestataire_id', $prestataireIds)
            ->selectRaw('prestataire_id, COUNT(*) as total, AVG(note) as moyenne')
            ->groupBy('prestataire_id')
            ->get()
            ->mapWithKeys(fn ($row) => [
                (string) $row->prestataire_id => [
                    'note' => self::formater($row->moyenne),
                    'nombre' => (int) $row->total,
                ],
            ]);
    }

    /**
     * Note moyenne formatee a la francaise (une seule decimale).
     */
    private static function formater(mixed $moyenne): ?string
    {
        if ($moyenne === null) {
            return null;
        }

        return number_format((float) $moyenne, 1, ',', '.');
    }
}
