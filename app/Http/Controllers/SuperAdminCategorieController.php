<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use App\Support\Libelle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Espace super administration : gestion des categories de prestations.
 *
 * La taxonomie des categories est globale a la plateforme (spec §2.1 :
 * « gerer les categories ») : elle est creee et maintenue par le Super Admin,
 * puis proposee aux professionnels dans leur formulaire de prestation.
 *
 * Une categorie n'est jamais detruite implicitement : la suppression est
 * refusee tant que des prestations y sont rattachees, afin qu'aucune
 * prestation ne perde sa categorie sans que l'administration l'ait decide.
 */
class SuperAdminCategorieController extends Controller
{
    /**
     * Liste des categories et nombre de prestations rattachees.
     */
    public function index(): Response
    {
        $categories = Categorie::query()
            ->withCount('services')
            ->orderBy('ordre')
            ->orderBy('nom')
            ->get();

        return Inertia::render('SuperAdmin/Categories', [
            'categories' => $categories->map(fn (Categorie $categorie) => [
                'id' => $categorie->id,
                'nom' => $categorie->nom,
                'description' => $categorie->description,
                'actif' => (bool) $categorie->actif,
                'ordre' => (int) $categorie->ordre,
                'services' => (int) $categorie->services_count,
            ])->all(),
        ]);
    }

    /**
     * Cree une categorie.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCategorie($request);

        Categorie::create([
            'nom' => $validated['nom'],
            'description' => $validated['description'] ?? null,
            'actif' => $request->boolean('actif', true),
            'ordre' => $validated['ordre'] ?? 0,
        ]);

        return back()->with(
            'success',
            Libelle::message('categorie_ajoutee', [], 'La catégorie a été créée.')
        );
    }

    /**
     * Met a jour une categorie.
     */
    public function update(Request $request, Categorie $categorie): RedirectResponse
    {
        $validated = $this->validateCategorie($request, $categorie);

        $categorie->update([
            'nom' => $validated['nom'],
            'description' => $validated['description'] ?? null,
            'actif' => $request->boolean('actif'),
            'ordre' => $validated['ordre'] ?? 0,
        ]);

        return back()->with(
            'success',
            Libelle::message('categorie_mise_a_jour', [], 'La catégorie a été mise à jour.')
        );
    }

    /**
     * Supprime une categorie.
     *
     * La suppression est refusee si des prestations y sont encore
     * rattachees : la desactivation permet de retirer une categorie des
     * formulaires sans perdre ce classement.
     */
    public function destroy(Categorie $categorie): RedirectResponse
    {
        if ($categorie->services()->exists()) {
            throw ValidationException::withMessages([
                'categorie' => 'Des prestations sont encore rattachées à cette catégorie. Désactivez-la plutôt que de la supprimer.',
            ]);
        }

        $categorie->delete();

        return back()->with(
            'success',
            Libelle::message('categorie_supprimee', [], 'La catégorie a été supprimée.')
        );
    }

    /**
     * Regles de validation d'une categorie.
     */
    private function validateCategorie(Request $request, ?Categorie $categorie = null): array
    {
        return $request->validate([
            'nom' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categories', 'nom')->ignore($categorie?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'ordre' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'actif' => ['nullable', 'boolean'],
        ]);
    }
}
