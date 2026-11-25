<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ServiceVariant;
use App\Models\User;
use App\Support\Libelle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Variantes de prestation (spec §7).
 *
 * Une prestation peut proposer plusieurs variantes (taille, longueur,
 * complexite) : chacune a son propre prix et sa propre duree. Les variantes
 * appartiennent a un professionnel : il ne peut gerer que les variantes de ses
 * propres prestations.
 *
 * Le prix et la duree de la variante sont recalcules par le serveur au moment
 * de la reservation (voir `App\Support\ReservationBooking`) : le navigateur ne
 * peut pas les fixer.
 */
class ServiceVariantController extends Controller
{
    /**
     * Ajoute une variante a une prestation du professionnel connecte.
     */
    public function store(Request $request, Service $service): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $service = $user->services()->findOrFail($service->id);

        $validated = $this->validateVariant($request, $service);

        $service->variantes()->create([
            'nom' => $validated['nom'],
            'description' => $validated['description'] ?? null,
            'prix' => $validated['prix'],
            'duree_minutes' => $validated['duree_minutes'],
            'actif' => $request->boolean('actif', true),
        ]);

        return back()->with(
            'success',
            Libelle::message('variante_ajoutee', [], 'La variante a été ajoutée.')
        );
    }

    /**
     * Met a jour une variante du professionnel connecte.
     */
    public function update(Request $request, ServiceVariant $variante): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $variante = $this->varianteDuProfessionnel($user, $variante);

        $validated = $this->validateVariant($request, $variante->service, $variante);

        $variante->update([
            'nom' => $validated['nom'],
            'description' => $validated['description'] ?? null,
            'prix' => $validated['prix'],
            'duree_minutes' => $validated['duree_minutes'],
            'actif' => $request->boolean('actif'),
        ]);

        return back()->with(
            'success',
            Libelle::message('variante_mise_a_jour', [], 'La variante a été mise à jour.')
        );
    }

    /**
     * Supprime une variante du professionnel connecte.
     *
     * Les commandes deja passees conservent le libelle de la variante
     * (`nom_variante`) : l'historique reste lisible meme apres la suppression.
     */
    public function destroy(ServiceVariant $variante): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $variante = $this->varianteDuProfessionnel($user, $variante);

        $variante->delete();

        return back()->with(
            'success',
            Libelle::message('variante_supprimee', [], 'La variante a été supprimée.')
        );
    }

    /**
     * La variante appartient-elle au professionnel connecte ?
     *
     * Le rattachement passe par la prestation : la table `service_variants`
     * porte `service_id`, la prestation porte `prestataire_id`.
     */
    private function varianteDuProfessionnel(User $user, ServiceVariant $variante): ServiceVariant
    {
        $trouvee = ServiceVariant::query()
            ->whereHas('service', fn ($query) => $query->where('prestataire_id', $user->id))
            ->find($variante->id);

        abort_if($trouvee === null, 404);

        return $trouvee;
    }

    /**
     * Regles de validation d'une variante.
     */
    private function validateVariant(Request $request, Service $service, ?ServiceVariant $variante = null): array
    {
        return $request->validate([
            'nom' => [
                'required',
                'string',
                'max:120',
                // Une prestation ne peut pas proposer deux variantes de meme
                // nom : la contrainte est aussi portee par la base.
                // La variante en cours de modification est exclue : garder
                // son nom ne doit pas etre refuse.
                Rule::unique('service_variants', 'nom')
                    ->where('service_id', $service->id)
                    ->ignore($variante?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'prix' => ['required', 'integer', 'min:1', 'max:100000000'],
            'duree_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'actif' => ['nullable', 'boolean'],
        ]);
    }
}
