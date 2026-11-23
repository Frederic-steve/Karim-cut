<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\PrestataireProfile;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use App\Support\ImageFichier;
use App\Support\Libelle;
use App\Support\NoteAvis;
use App\Support\PrestataireFiche;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Page d'accueil publique.
 *
 * Toutes les sections sont alimentees par les donnees reelles de la
 * plateforme : aucune carte ni aucun temoignage n'est invente.
 */
class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $prestataires = User::query()
            ->where('role', 'prestataire')
            ->whereHas('prestataireProfile', fn ($query) => $query->where('statut_validation', 'valide'))
            ->with(['prestataireProfile', 'services'])
            ->get();

        $notes = NoteAvis::parPrestataires($prestataires->pluck('id')->all());

        return Inertia::render('Home', [
            'stats' => [
                ['label' => Libelle::libelle('professionnels_actifs'), 'value' => (string) $prestataires->count()],
                ['label' => Libelle::libelle('prestations_publiees'), 'value' => (string) $prestataires->sum(fn ($p) => $p->services->count())],
                ['label' => Libelle::libelle('reservations'), 'value' => (string) Commande::count()],
                ['label' => Libelle::libelle('clients_accompagnes'), 'value' => (string) User::where('role', 'client')->count()],
            ],
            'categories' => $this->categories($prestataires),
            'villes' => $this->villes(),
            'prestataires' => $this->prestatairesPopulaires($prestataires, $notes),
            'prestations' => $this->prestationsVedettes($prestataires),
            'temoignages' => $this->temoignages(),
        ]);
    }

    /**
     * Categories de services, comptees sur les professionnels valides.
     */
    private function categories(Collection $prestataires): array
    {
        $categories = [];

        foreach ($prestataires as $prestataire) {
            $type = $prestataire->prestataireProfile?->type_professionnel;

            if (! $type) {
                continue;
            }

            $cle = Libelle::typeProfessionnel($type);

            $categories[$cle] = ($categories[$cle] ?? 0) + 1;
        }

        return collect($categories)
            ->map(fn (int $nombre, string $libelle) => [
                'libelle' => $libelle,
                'nombre' => $nombre,
            ])
            ->sortByDesc('nombre')
            ->values()
            ->all();
    }

    /**
     * Villes couvertes, pour la recherche rapide.
     */
    private function villes(): array
    {
        return PrestataireProfile::query()
            ->where('statut_validation', 'valide')
            ->whereNotNull('ville')
            ->distinct()
            ->orderBy('ville')
            ->pluck('ville')
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Professionnels mises en avant, classes par note puis par volume d'avis.
     */
    private function prestatairesPopulaires(Collection $prestataires, Collection $notes): array
    {
        return $prestataires
            ->map(function (User $prestataire) use ($notes) {
                $note = $notes->get((string) $prestataire->id) ?? ['note' => null, 'nombre' => 0];

                return [
                    'id' => $prestataire->id,
                    'nom' => $prestataire->prestataireProfile?->nom_salon ?? $prestataire->name,
                    'type' => Libelle::typeProfessionnel($prestataire->prestataireProfile?->type_professionnel),
                    'ville' => $prestataire->prestataireProfile?->ville ?? $prestataire->adresse ?? 'Douala',
                    'quartier' => $prestataire->prestataireProfile?->quartier,
                    'photo_vitrine' => PrestataireFiche::photoUrl($prestataire->prestataireProfile?->photo_vitrine),
                    'note' => $note['note'],
                    'nombre_avis' => $note['nombre'],
                    'accepte_domicile' => (bool) $prestataire->prestataireProfile?->accepte_domicile,
                    'services' => $prestataire->services->take(3)->map(fn (Service $service) => [
                        'nom' => $service->nom_service,
                        'prix' => (float) $service->prix,
                    ])->all(),
                ];
            })
            ->sortByDesc(fn (array $item) => [$item['nombre_avis'], (float) ($item['note'] ?? 0)])
            ->values()
            ->take(6)
            ->all();
    }

    /**
     * Prestations vedettes : les plus demandees chez les professionnels valides.
     */
    private function prestationsVedettes(Collection $prestataires): array
    {
        return $prestataires
            ->flatMap(fn (User $prestataire) => $prestataire->services->map(fn (Service $service) => [
                'id' => $service->id,
                'nom' => $service->nom_service,
                'description' => $service->description,
                'image' => ImageFichier::url($service->image),
                'prix' => (float) $service->prix,
                'duree' => $service->duree_minutes,
                'lieu' => $service->type_service,
                'prestataire' => $prestataire->prestataireProfile?->nom_salon ?? $prestataire->name,
                'prestataire_id' => $prestataire->id,
                'photo_vitrine' => PrestataireFiche::photoUrl($prestataire->prestataireProfile?->photo_vitrine),
            ]))
            ->sortByDesc(fn (array $service) => $service['prix'])
            ->values()
            ->take(6)
            ->all();
    }

    /**
     * Temoignages : derniers avis clients publies.
     */
    private function temoignages(): array
    {
        return Review::query()
            ->with(['client', 'prestataire.prestataireProfile'])
            ->whereNotNull('commentaire')
            ->where('commentaire', '!=', '')
            ->latest()
            ->take(3)
            ->get()
            ->map(fn (Review $avis) => [
                'id' => $avis->id,
                'auteur' => $avis->client?->name ?? 'Client KARIM CUT',
                'note' => (int) $avis->note,
                'commentaire' => $avis->commentaire,
                'salon' => $avis->prestataire?->prestataireProfile?->nom_salon
                    ?? $avis->prestataire?->name
                    ?? 'Professionnel KARIM CUT',
                'date' => Libelle::date($avis->created_at),
            ])
            ->all();
    }
}
