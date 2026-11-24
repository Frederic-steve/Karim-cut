<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Libelle;
use App\Support\PrestataireFiche;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PrestataireProfileController extends Controller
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

    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $user->prestataireProfile()->firstOrCreate([], [
            'nom_salon' => $user->name,
            'statut_validation' => 'en_attente',
        ]);

        return Inertia::render('Prestataire/Profile', [
            'profile' => [
                'nom_salon' => $profile->nom_salon,
                'type_professionnel' => $profile->type_professionnel,
                'bio' => $profile->bio,
                'telephone_salon' => $profile->telephone_salon ?: $user->phone,
                'ville' => $profile->ville,
                'quartier' => $profile->quartier,
                'adresse_salon' => $profile->adresse_salon,
                'accepte_domicile' => $profile->accepte_domicile,
                'photo_vitrine' => $this->photoUrl($profile->photo_vitrine),
                'photos' => collect($profile->photos ?? [])->map(fn (string $path) => [
                    'path' => $path,
                    'url' => $this->photoUrl($path),
                ])->all(),
                'statut_validation' => $profile->statut_validation,
            ],
        ]);
    }

    /**
     * Apercu prive de la fiche publique.
     *
     * La fiche publique (/professionnels/{id}) reste reservee aux professionnels
     * valides (404 sinon) : cet apercu permet au prestataire de voir ce que les
     * clients decouvriront, sans contourner la validation par le Super Admin.
     */
    public function apercu(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $user->prestataireProfile()->firstOrCreate([], [
            'nom_salon' => $user->name,
            'statut_validation' => 'en_attente',
        ]);

        return Inertia::render('Prestataire/Apercu', [
            'prestataire' => PrestataireFiche::payload($user->fresh()),
            'statut_validation' => $user->prestataireProfile?->statut_validation ?? 'en_attente',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $user->prestataireProfile()->firstOrCreate([], [
            'nom_salon' => $user->name,
            'statut_validation' => 'en_attente',
        ]);

        $validated = $request->validate([
            'nom_salon' => ['required', 'string', 'max:160'],
            'type_professionnel' => ['required', Rule::in(['coiffeur', 'coiffeuse', 'barbier', 'salon_beaute'])],
            'bio' => ['nullable', 'string', 'max:2000'],
            'telephone_salon' => ['nullable', 'string', 'max:30'],
            'ville' => ['required', 'string', 'max:100'],
            'quartier' => ['nullable', 'string', 'max:100'],
            'adresse_salon' => ['nullable', 'string', 'max:255'],
            'accepte_domicile' => ['sometimes', 'boolean'],
            'photo_vitrine' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'supprimer_photo_vitrine' => ['nullable', 'boolean'],
            'photos' => ['nullable', 'array', 'max:8'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'supprimer_photos' => ['nullable', 'array', 'max:8'],
            'supprimer_photos.*' => ['string', 'max:500'],
        ]);

        // Controle du type MIME reel des images : la regle de validation
        // porte sur l'extension devinee, ce controle porte sur le contenu.
        $this->verifierImages($request);

        $gallery = $profile->photos ?? [];
        $removedGallery = $validated['supprimer_photos'] ?? [];
        if (array_diff($removedGallery, $gallery)) {
            throw ValidationException::withMessages([
                'supprimer_photos' => 'La galerie a changé. Rechargez la page et réessayez.',
            ]);
        }

        $remainingGallery = array_values(array_diff($gallery, $removedGallery));
        $newPhotos = $request->file('photos', []);
        if (count($remainingGallery) + count($newPhotos) > 8) {
            throw ValidationException::withMessages([
                'photos' => 'La galerie peut contenir au maximum 8 images.',
            ]);
        }

        $oldCover = $profile->photo_vitrine;
        $newCover = $oldCover;
        if ($request->boolean('supprimer_photo_vitrine')) {
            $newCover = null;
        }
        if ($request->hasFile('photo_vitrine')) {
            $newCover = $request->file('photo_vitrine')->store('prestataires/'.$user->id.'/couverture', 'public');
        }

        $storedPhotos = [];
        foreach ($newPhotos as $photo) {
            $storedPhotos[] = $photo->store('prestataires/'.$user->id.'/galerie', 'public');
        }
        $nextGallery = array_values(array_merge($remainingGallery, $storedPhotos));

        $profile->update([
            'nom_salon' => $validated['nom_salon'],
            'type_professionnel' => $validated['type_professionnel'],
            'bio' => $validated['bio'] ?? null,
            'telephone_salon' => $validated['telephone_salon'] ?? null,
            'ville' => trim($validated['ville']),
            'quartier' => isset($validated['quartier']) ? trim($validated['quartier']) : null,
            'adresse_salon' => isset($validated['adresse_salon']) ? trim($validated['adresse_salon']) : null,
            'accepte_domicile' => $request->boolean('accepte_domicile'),
            'photo_vitrine' => $newCover,
            'photos' => $nextGallery,
        ]);

        $user->forceFill([
            'phone' => $validated['telephone_salon'] ?? null,
            'adresse' => implode(', ', array_filter([
                trim($validated['ville']),
                isset($validated['quartier']) ? trim($validated['quartier']) : null,
            ])),
        ])->save();

        if ($oldCover !== $newCover) {
            $this->deleteStoredPhoto($oldCover);
        }
        foreach ($removedGallery as $path) {
            $this->deleteStoredPhoto($path);
        }

        return back()->with(
            'success',
            Libelle::message('profil_salon_mis_a_jour', [], 'La fiche de votre salon a été mise à jour.')
        );
    }

    /**
     * Verifie le type MIME reel des images televersees.
     *
     * Le fichier doit presenter un type MIME de la liste blanche et etre une
     * image reellement decodable : un fichier renomme (par exemple un script
     * PHP) est refuse.
     */
    private function verifierImages(Request $request): void
    {
        $fichiers = array_filter(array_merge(
            [$request->file('photo_vitrine')],
            (array) $request->file('photos', [])
        ));

        foreach ($fichiers as $fichier) {
            if (! $fichier instanceof UploadedFile) {
                continue;
            }

            $mime = (string) $fichier->getMimeType();
            $dimensions = @getimagesize($fichier->getRealPath());

            if (! in_array($mime, self::MIME_IMAGES, true) || $dimensions === false) {
                throw ValidationException::withMessages([
                    'photo_vitrine' => 'Le fichier envoyé n’est pas une image valide (JPEG, PNG ou WebP uniquement).',
                ]);
            }
        }
    }

    private function photoUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return Str::startsWith($path, ['http://', 'https://'])
            ? $path
            : asset('storage/'.ltrim($path, '/'));
    }

    private function deleteStoredPhoto(?string $path): void
    {
        if ($path && ! Str::startsWith($path, ['http://', 'https://'])) {
            Storage::disk('public')->delete($path);
        }
    }
}
