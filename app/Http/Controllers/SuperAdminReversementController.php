<?php

namespace App\Http\Controllers;

use App\Models\Virement;
use App\Notifications\ReversementEffectueNotification;
use App\Support\CurrencyFormatter;
use App\Support\Libelle;
use App\Support\Notificateur;
use App\Support\ReglagesPlateforme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Espace super administration : reversements vers les professionnels.
 *
 * Filtre la file des virements « a virer » : ce sont les montants nets
 * encaisses sur le numero collecteur de la plateforme et dus aux
 * professionnels. Les API marchandes MTN / Orange Money n'etant pas
 * connectees, l'administration execute chaque virement depuis le compte
 * collecteur puis le marque « viré » : la trace reste dans la plateforme.
 */
class SuperAdminReversementController extends Controller
{
    /**
     * File des reversements.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'statut' => ['nullable', Rule::in(Virement::STATUTS)],
        ]);

        $statut = $filters['statut'] ?? null;

        $virements = Virement::query()
            ->with(['prestataire.prestataireProfile', 'paiement.client'])
            ->when($statut !== null, fn ($query) => $query->where('statut', $statut))
            ->latest()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Virement $virement) => $this->ligne($virement));

        $aVirer = Virement::query()->where('statut', Virement::STATUT_A_VIRER);

        return Inertia::render('SuperAdmin/Reversements', [
            'virements' => $virements,
            'filters' => [
                'statut' => $statut,
            ],
            'summary' => [
                'a_virer' => CurrencyFormatter::format((clone $aVirer)->sum('montant')),
                'a_virer_count' => (string) (clone $aVirer)->count(),
                'vire' => CurrencyFormatter::format(
                    Virement::query()->where('statut', Virement::STATUT_VIRE)->sum('montant')
                ),
                'commissions' => CurrencyFormatter::format(Virement::query()->sum('commission')),
            ],
            'statuts' => collect(Virement::STATUTS)->map(fn (string $statut) => [
                'value' => $statut,
                'label' => Libelle::statutVirement($statut),
            ])->all(),
        ]);
    }

    /**
     * Marque un reversement comme execute.
     *
     * Le numero de destination peut etre renseigne a ce moment-la : un
     * professionnel sans numero Mobile Money connu ne bloque pas le
     * reversement.
     */
    public function update(Request $request, Virement $virement): RedirectResponse
    {
        $validated = $request->validate([
            'statut' => ['required', Rule::in([Virement::STATUT_VIRE])],
            'numero_destinataire' => ['nullable', 'string', 'max:30'],
        ]);

        // Un virement deja execute n'est jamais reecrit.
        if ($virement->statut === Virement::STATUT_VIRE) {
            return back()->with(
                'error',
                Libelle::message('reversement_deja_vire', [], 'Ce reversement a déjà été viré.')
            );
        }

        $numero = trim((string) ($validated['numero_destinataire'] ?? ''));

        if ($numero === '') {
            $numero = (string) $virement->numero_destinataire;
        }

        if ($numero === '') {
            return back()->with(
                'error',
                Libelle::message(
                    'reversement_numero_requis',
                    [],
                    'Renseignez le numéro Mobile Money du professionnel avant de valider le virement.'
                )
            );
        }

        $virement->update([
            'statut' => Virement::STATUT_VIRE,
            'numero_destinataire' => ReglagesPlateforme::normaliserNumero($numero),
            'date_virement' => now(),
        ]);

        // Le professionnel est prevenu que le transfert a ete execute.
        Notificateur::envoyer(
            $virement->prestataire,
            new ReversementEffectueNotification(
                montantNet: CurrencyFormatter::format($virement->montant),
                numero: (string) $virement->numero_destinataire,
                url: route('prestataire.paiements'),
            ),
        );

        return back()->with(
            'success',
            Libelle::message('reversement_vire', [], 'Le reversement a été marqué comme viré.')
        );
    }

    /**
     * Ligne d'un reversement.
     *
     * @return array<string, mixed>
     */
    private function ligne(Virement $virement): array
    {
        return [
            'id' => $virement->id,
            'reference' => $virement->reference ?? 'RV-'.$virement->id,
            'prestataire' => $virement->prestataire?->prestataireProfile?->nom_salon
                ?? $virement->prestataire?->name
                ?? Libelle::libelle('prestataire_supprime'),
            'client' => $virement->paiement?->client?->name ?? Libelle::libelle('client_supprime'),
            'paiement_reference' => $virement->paiement?->reference ?? '—',
            'reference_transaction' => $virement->paiement?->reference_transaction,
            'montant' => CurrencyFormatter::format($virement->montant),
            'commission' => CurrencyFormatter::format($virement->commission),
            'numero_destinataire' => $virement->numero_destinataire,
            'statut' => $virement->statut,
            'statut_libelle' => Libelle::statutVirement($virement->statut),
            'statut_variant' => Libelle::statutVirementVariant($virement->statut),
            'date' => Libelle::dateHeure($virement->created_at),
            'date_virement' => $virement->date_virement
                ? Libelle::dateHeure($virement->date_virement)
                : null,
        ];
    }
}
