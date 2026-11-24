<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use App\Models\User;
use App\Support\Libelle;
use App\Support\NoteAvis;
use App\Support\PrestataireFiche;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Favoris du client (spec §33).
 *
 * Un client met un professionnel en favori depuis sa fiche publique et
 * retrouve sa liste dans l'espace client. Les operations sont toujours
 * scopees sur l'utilisateur connecte : un client ne peut jamais voir ni
 * modifier les favoris d'un autre client.
 */
class FavorisController extends Controller
{
    /**
     * Nombre de favoris par page.
     */
    private const PAR_PAGE = 12;

    /**
     * Liste des favoris du client connecte.
     */
    public function index(): Response
    {
        /** @var User $user */
        $user = Auth::user();

        $favoris = $user->favoris()
            ->with('prestataire.prestataireProfile')
            ->latest()
            ->paginate(self::PAR_PAGE);

        // Les notes de tous les professionnels affiches sont calculees en
        // une seule requete, et non une par favori.
        $notes = NoteAvis::parPrestataires(
            $favoris->getCollection()->pluck('prestataire_id')->all()
        );

        // `through()` conserve la structure du paginateur (page courante,
        // pagination) tout en transformant les lignes.
        return Inertia::render('Client/Favoris', [
            'favoris' => $favoris->through(function (Favorite $favori) use ($notes) {
                $prestataire = $favori->prestataire;
                $profile = $prestataire?->prestataireProfile;
                $note = $notes->get((string) $favori->prestataire_id, ['note' => null, 'nombre' => 0]);

                return [
                    'id' => $favori->id,
                    'prestataire' => [
                        'id' => $prestataire?->id,
                        'nom' => $profile?->nom_salon ?? $prestataire?->name,
                        'type_professionnel' => $profile?->type_professionnel,
                        'ville' => $profile?->ville ?? $prestataire?->adresse ?? 'Douala',
                        'quartier' => $profile?->quartier,
                        'photo' => PrestataireFiche::photoUrl($profile?->photo_vitrine),
                        'note' => $note['note'],
                        'nombre_avis' => $note['nombre'],
                    ],
                    'ajoute_le' => $favori->created_at?->toDateString(),
                ];
            })->toArray(),
        ]);
    }

    /**
     * Ajoute un professionnel aux favoris du client connecte.
     *
     * L'opération est idempotente : ajouter deux fois le meme professionnel
     * ne cree pas de doublon (contrainte d'unicite en base).
     */
    public function store(User $prestataire): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $this->estPrestataireValide($prestataire)) {
            abort(404);
        }

        Favorite::firstOrCreate([
            'user_id' => $user->id,
            'prestataire_id' => $prestataire->id,
        ]);

        return back()->with(
            'success',
            Libelle::message('favori_ajoute', [], 'Le professionnel a été ajouté à vos favoris.')
        );
    }

    /**
     * Retire un professionnel des favoris du client connecte.
     */
    public function destroy(User $prestataire): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $user->favoris()->where('prestataire_id', $prestataire->id)->delete();

        return back()->with(
            'success',
            Libelle::message('favori_retire', [], 'Le professionnel a été retiré de vos favoris.')
        );
    }

    /**
     * Un professionnel n'est mettable en favori que s'il est valide et
     * visible publiquement.
     */
    private function estPrestataireValide(User $prestataire): bool
    {
        return $prestataire->role === 'prestataire'
            && $prestataire->prestataireProfile?->statut_validation === 'valide';
    }
}
