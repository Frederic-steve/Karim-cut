<?php

namespace App\Http\Controllers;

use App\Models\Abonnement;
use App\Support\CurrencyFormatter;
use App\Support\Libelle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SuperAdminAbonnementController extends Controller
{
    /**
     * Nombre d'abonnements affiches par page dans la liste paginee.
     */
    private const PAR_PAGE = 20;

    public function index(): Response
    {
        $query = Abonnement::query();

        $abonnements = Abonnement::query()
            ->with(['prestataire.prestataireProfile', 'validateur'])
            ->latest()
            ->paginate(self::PAR_PAGE)
            ->withQueryString();

        return Inertia::render('SuperAdmin/Abonnements', [
            'summary' => [
                'pending' => (clone $query)->where('statut', Abonnement::STATUT_EN_ATTENTE)->count(),
                // Un abonnement dont la date de fin est passee n'est plus actif,
                // meme si la tache d'expiration n'est pas encore passee.
                'active' => (clone $query)
                    ->where('statut', Abonnement::STATUT_ACTIF)
                    ->where(fn ($active) => $active->whereNull('fin')->orWhere('fin', '>', now()))
                    ->count(),
                'monthly_revenue' => CurrencyFormatter::format(
                    (clone $query)->where('statut', Abonnement::STATUT_ACTIF)->where('offre', '!=', 'free')
                        ->where(fn ($active) => $active->whereNull('fin')->orWhere('fin', '>', now()))
                        ->sum('montant')
                ),
            ],
            'abonnements' => $abonnements->through(fn (Abonnement $abonnement) => [
                'id' => $abonnement->id,
                'prestataire' => $abonnement->prestataire?->prestataireProfile?->nom_salon
                    ?? $abonnement->prestataire?->name
                    ?? Libelle::libelle('compte_supprime'),
                'email' => $abonnement->prestataire?->email,
                'offre' => config("abonnements.plans.{$abonnement->offre}.nom", $abonnement->offre),
                'montant' => CurrencyFormatter::format($abonnement->montant),
                'statut' => $abonnement->statut,
                'moyen_paiement' => str_replace('_', ' ', $abonnement->moyen_paiement ?? '—'),
                'reference' => $abonnement->reference_paiement ?? '—',
                'date' => $abonnement->created_at?->format('d/m/Y H:i'),
                'modifiable' => $abonnement->statut === Abonnement::STATUT_EN_ATTENTE,
            ]),
        ]);
    }

    public function update(Request $request, Abonnement $abonnement): RedirectResponse
    {
        $validated = $request->validate([
            'statut' => ['required', Rule::in(['actif', 'refuse'])],
        ]);

        DB::transaction(function () use ($abonnement, $validated): void {
            $abonnement = Abonnement::query()->whereKey($abonnement->id)->lockForUpdate()->firstOrFail();
            abort_unless($abonnement->statut === Abonnement::STATUT_EN_ATTENTE, 409);

            if ($validated['statut'] === 'actif') {
                Abonnement::query()
                    ->where('prestataire_id', $abonnement->prestataire_id)
                    ->where('statut', Abonnement::STATUT_ACTIF)
                    ->update(['statut' => Abonnement::STATUT_EXPIRE, 'fin' => now()]);
            }

            $startsAt = $validated['statut'] === 'actif' ? now() : null;
            $endsAt = $startsAt && $abonnement->offre !== 'free' ? $startsAt->copy()->addMonth() : null;

            $abonnement->update([
                'statut' => $validated['statut'],
                'valide_par' => Auth::id(),
                'debut' => $startsAt,
                'fin' => $endsAt,
            ]);
        });

        return back()->with(
            'success',
            $validated['statut'] === 'actif'
                ? Libelle::message('abonnement_active', [], 'L’abonnement est activé pour un mois.')
                : Libelle::message('abonnement_refuse', [], 'La demande d’abonnement a été refusée.')
        );
    }
}
