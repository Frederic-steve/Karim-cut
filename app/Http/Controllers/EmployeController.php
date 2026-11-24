<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Service;
use App\Models\User;
use App\Support\Libelle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Espace professionnel : gestion des employes du salon (spec §8).
 *
 * Un salon peut employer plusieurs collaborateurs. Chaque employe porte un
 * nom, un poste, un telephone, une photo, un statut et la liste des
 * prestations qu'il est autorise a realiser. Un employe peut disposer d'un
 * compte de connexion de role `employe` : c'est ce compte qui donne acces a
 * l'espace employe (agenda et reservations confiees).
 */
class EmployeController extends Controller
{
    /**
     * Types MIME acceptes pour la photo d'un employe.
     *
     * @var list<string>
     */
    public const MIME_IMAGES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * Nombre d'elements affiches par page dans la liste paginee.
     */
    private const PAR_PAGE = 20;

    /**
     * Equipe du salon, paginee cote serveur.
     *
     * Le paginateur est serialise par Inertia : la page consomme
     * `employes.data` et `employes.links`. La liste des prestations
     * disponibles (cases a cocher du formulaire) reste complete.
     */
    public function index(): Response
    {
        /** @var User $user */
        $user = Auth::user();

        $employes = $user->employes()
            ->with(['services:id', 'user:id,email'])
            ->latest()
            ->paginate(self::PAR_PAGE)
            ->withQueryString();

        return Inertia::render('Prestataire/Employes', [
            'employes' => $employes->through(fn (Employee $employe) => [
                'id' => $employe->id,
                'nom' => $employe->nom,
                'poste' => $employe->poste,
                'telephone' => $employe->telephone,
                'photo' => $this->photoUrl($employe->photo),
                'statut' => $employe->statut,
                'services' => $employe->services->pluck('id')->all(),
                'toutes_prestations' => $employe->services->isEmpty(),
                'email' => $employe->user?->email,
                'a_un_compte' => $employe->user_id !== null,
            ]),
            'services' => $user->services()->orderBy('nom_service')->get()->map(fn (Service $service) => [
                'id' => $service->id,
                'nom' => $service->nom_service,
            ])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $this->validateEmploye($request, $user);

        // Un compte de connexion n'est cree que si une adresse est fournie :
        // l'employe reste selectionnable dans les reservations meme sans acces
        // personnel.
        if (filled($validated['email'] ?? null) && blank($validated['password'] ?? null)) {
            throw ValidationException::withMessages([
                'password' => 'Indiquez un mot de passe pour créer l’accès de cet employé.',
            ]);
        }

        if (blank($validated['email'] ?? null) && filled($validated['password'] ?? null)) {
            throw ValidationException::withMessages([
                'email' => 'Indiquez l’adresse e-mail du compte de connexion.',
            ]);
        }

        $employe = DB::transaction(function () use ($request, $user, $validated) {
            $employe = $user->employes()->create([
                'nom' => $validated['nom'],
                'poste' => $validated['poste'],
                'telephone' => $validated['telephone'] ?? null,
                'photo' => null,
                'statut' => $validated['statut'],
            ]);

            $employe->services()->sync($validated['services'] ?? []);

            if (filled($validated['email'] ?? null)) {
                $employe->forceFill([
                    'user_id' => $this->creerCompte($validated),
                ])->save();
            }

            if ($request->hasFile('photo')) {
                $this->enregistrerPhoto($request, $employe);
            }

            return $employe;
        });

        return back()->with(
            'success',
            Libelle::message('employe_ajoute', ['nom' => $employe->nom], "L’employé « {$employe->nom} » a été ajouté.")
        );
    }

    public function update(Request $request, Employee $employe): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        // La fiche appartient au salon connecte : une requete vers la fiche
        // d'un autre salon est rejetee.
        $employe = $user->employes()->findOrFail($employe->id);

        $validated = $this->validateEmploye($request, $user, $employe);

        if (filled($validated['email'] ?? null) && blank($validated['password'] ?? null) && ! $employe->user_id) {
            throw ValidationException::withMessages([
                'password' => 'Indiquez un mot de passe pour créer l’accès de cet employé.',
            ]);
        }

        DB::transaction(function () use ($request, $validated, $employe) {
            $employe->update([
                'nom' => $validated['nom'],
                'poste' => $validated['poste'],
                'telephone' => $validated['telephone'] ?? null,
                'statut' => $validated['statut'],
            ]);

            $employe->services()->sync($validated['services'] ?? []);

            if (filled($validated['email'] ?? null)) {
                $compte = $employe->user;

                if (! $compte) {
                    $employe->forceFill([
                        'user_id' => $this->creerCompte($validated),
                    ])->save();
                } else {
                    $compte->forceFill([
                        'name' => $validated['nom'],
                        'email' => $validated['email'],
                        'phone' => $validated['telephone'] ?? null,
                    ]);

                    if (filled($validated['password'] ?? null)) {
                        $compte->forceFill(['password' => Hash::make($validated['password'])]);
                    }

                    $compte->save();
                }
            }

            if ($request->hasFile('photo')) {
                $this->enregistrerPhoto($request, $employe);
            }
        });

        return back()->with(
            'success',
            Libelle::message(
                'employe_mis_a_jour',
                ['nom' => $employe->nom],
                "La fiche de « {$employe->nom} » a été mise à jour."
            )
        );
    }

    public function destroy(Employee $employe): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $employe = $user->employes()->findOrFail($employe->id);

        // Un employe qui a deja realise des reservations n'est pas supprime :
        // l'historique doit rester rattache a la personne. Le salon le passe
        // en « inactif » pour le retirer des propositions.
        if ($employe->commandes()->exists()) {
            return back()->withErrors([
                'employes' => 'Cet employé a déjà des réservations à son nom. Passez-le en « inactif » pour le retirer des propositions sans perdre l’historique.',
            ]);
        }

        $compte = $employe->user;

        DB::transaction(function () use ($employe, $compte) {
            $employe->services()->detach();
            $employe->delete();

            // Le compte de connexion est supprime avec la fiche : il n'existe
            // que pour cette personne.
            $compte?->delete();
        });

        return back()->with(
            'success',
            Libelle::message('employe_fiche_supprimee', [], 'La fiche de l’employé a été supprimée.')
        );
    }

    /**
     * Validation de la fiche d'un employe.
     *
     * @return array<string, mixed>
     */
    private function validateEmploye(Request $request, User $prestataire, ?Employee $employe = null): array
    {
        $validated = $request->validate([
            'nom' => ['required', 'string', 'max:120'],
            'poste' => ['required', 'string', 'max:80'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'statut' => ['required', Rule::in(Employee::STATUTS)],
            'services' => ['nullable', 'array', 'max:50'],
            'services.*' => [
                'integer',
                Rule::exists('services', 'id')->where('prestataire_id', $prestataire->id),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($employe?->user_id),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        // Controle du type MIME reel : la regle de validation porte sur
        // l'extension devinee, ce controle porte sur le contenu du fichier.
        $this->verifierPhoto($request);

        return $validated;
    }

    /**
     * Cree le compte de connexion de role `employe`.
     *
     * Le compte est cree par le professionnel : il n'y a donc pas de lien de
     * verification a attendre. L'adresse e-mail reste personnelle : elle
     * n'est jamais affichee publiquement.
     */
    private function creerCompte(array $validated): int
    {
        $compte = User::create([
            'name' => $validated['nom'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'employe',
            'phone' => $validated['telephone'] ?? null,
            'email_verified_at' => now(),
            'actif' => true,
        ]);

        return $compte->id;
    }

    /**
     * Verifie que le fichier envoye est reellement une image.
     */
    private function verifierPhoto(Request $request): void
    {
        $fichier = $request->file('photo');

        if (! $fichier instanceof UploadedFile) {
            return;
        }

        $mime = (string) $fichier->getMimeType();
        $dimensions = @getimagesize($fichier->getRealPath());

        if (! in_array($mime, self::MIME_IMAGES, true) || $dimensions === false) {
            throw ValidationException::withMessages([
                'photo' => 'Le fichier envoyé n’est pas une image valide (JPEG, PNG ou WebP uniquement).',
            ]);
        }
    }

    /**
     * Enregistre la photo de l'employe dans le stockage public.
     */
    private function enregistrerPhoto(Request $request, Employee $employe): void
    {
        $fichier = $request->file('photo');

        if (! $fichier instanceof UploadedFile) {
            return;
        }

        $path = $fichier->store('prestataires/'.$employe->prestataire_id.'/employes', 'public');

        $employe->forceFill(['photo' => $path])->save();
    }

    /**
     * URL publique de la photo stockee sur le disque `public`.
     */
    private function photoUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return Str::startsWith($path, ['http://', 'https://'])
            ? $path
            : asset('storage/'.ltrim($path, '/'));
    }
}
