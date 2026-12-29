<?php

namespace App\Http\Controllers;

use App\Models\Abonnement;
use App\Models\PaiementAbonnement;
use App\Support\CollecteurPlateforme;
use App\Support\CurrencyFormatter;
use App\Support\Libelle;
use App\Support\MobileMoney\MobileMoney;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AbonnementController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $plans = collect(config('abonnements.plans'))
            ->map(fn (array $plan, string $key) => [
                'code' => $key,
                'nom' => $plan['nom'],
                'prix' => $plan['prix'],
                'prix_formate' => CurrencyFormatter::format($plan['prix']),
                'periode' => Lang::has($periode = "ui.plans.periodes.{$plan['periode']}") ? trans($periode) : $plan['periode'],
                'avantages' => is_array($avantages = trans("ui.plans.{$key}")) ? $avantages : $plan['avantages'],
            ])
            ->values();

        return Inertia::render('Prestataire/Abonnements', [
            'plans' => $plans,
            // Paiement automatique : propose seulement si un compte marchand est branche.
            'paiementAutomatique' => MobileMoney::disponible(),
            'operateurs' => collect(config('mobile_money.operateurs'))
                ->map(fn (string $operateur) => ['value' => $operateur, 'label' => Libelle::moyenPaiement($operateur)])
                ->all(),
            // Parcours manuel : numeros de la plateforme vers lesquels transferer.
            'canauxPlateforme' => CollecteurPlateforme::canaux(),
            'paiementEnCours' => MobileMoney::disponible() ? $this->paiementEnCours($user) : null,
            'current' => $this->formatSubscription(
                $user->abonnements()
                    ->where(fn ($query) => $query
                        ->where('statut', Abonnement::STATUT_EN_ATTENTE)
                        ->orWhere(fn ($active) => $active->where('statut', Abonnement::STATUT_ACTIF)
                            ->where(fn ($period) => $period->whereNull('fin')->orWhere('fin', '>', now()))))
                    ->latest()
                    ->first()
            ),
            'history' => $user->abonnements()->latest()->limit(12)->get()
                ->map(fn (Abonnement $abonnement) => $this->formatSubscription($abonnement))
                ->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $plans = config('abonnements.plans');
        $validated = $request->validate([
            'offre' => ['required', 'string', Rule::in(array_keys($plans))],
            'moyen_paiement' => ['required_unless:offre,free', 'nullable', 'string', Rule::in(['orange_money', 'mtn_momo', 'virement'])],
            'reference_paiement' => ['required_unless:offre,free', 'nullable', 'string', 'max:120'],
        ]);

        $user = $request->user();
        $offer = $validated['offre'];

        return DB::transaction(function () use ($user, $offer, $plans, $validated): RedirectResponse {
            $hasPending = $user->abonnements()->where('statut', Abonnement::STATUT_EN_ATTENTE)->exists();
            $hasPaidActive = $user->abonnements()
                ->where('statut', Abonnement::STATUT_ACTIF)
                ->where('offre', '!=', 'free')
                ->where(fn ($query) => $query->whereNull('fin')->orWhere('fin', '>', now()))
                ->exists();
            $hasActiveFree = $user->abonnements()
                ->where('offre', 'free')
                ->where('statut', Abonnement::STATUT_ACTIF)
                ->exists();

            if ($hasPending || $hasPaidActive || ($offer === 'free' && $hasActiveFree)) {
                return back()->withErrors([
                    'offre' => 'Une offre active ou une demande en attente existe déjà sur votre compte.',
                ]);
            }

            $isFree = $offer === 'free';
            $user->abonnements()->create([
                'offre' => $offer,
                'montant' => $plans[$offer]['prix'],
                'statut' => $isFree ? Abonnement::STATUT_ACTIF : Abonnement::STATUT_EN_ATTENTE,
                'moyen_paiement' => $isFree ? null : $validated['moyen_paiement'],
                'reference_paiement' => $isFree ? null : $validated['reference_paiement'],
                'debut' => $isFree ? now() : null,
            ]);

            return back()->with(
                'success',
                $isFree
                    ? Libelle::message('abonnement_offre_gratuite', [], 'Votre offre gratuite est activée.')
                    : Libelle::message(
                        'abonnement_demande_enregistree',
                        [],
                        'Votre demande est enregistrée et sera activée après vérification du paiement.'
                    )
            );
        });
    }

    /**
     * Dernier paiement automatique encore en attente de confirmation.
     *
     * @return array<string, string>|null
     */
    private function paiementEnCours($user): ?array
    {
        $paiement = PaiementAbonnement::query()
            ->where('prestataire_id', $user->id)
            ->where('statut', PaiementAbonnement::STATUT_EN_ATTENTE)
            ->latest()
            ->first();

        return $paiement ? [
            'operateur' => Libelle::moyenPaiement($paiement->operateur),
            'numero' => $paiement->numero_masque,
            'montant' => CurrencyFormatter::format($paiement->montant),
            'depuis' => Libelle::dateHeure($paiement->created_at),
        ] : null;
    }

    private function formatSubscription(?Abonnement $abonnement): ?array
    {
        if (! $abonnement) {
            return null;
        }

        $isExpired = $abonnement->estExpire();

        return [
            'id' => $abonnement->id,
            'offre' => $abonnement->offre,
            'nom' => config("abonnements.plans.{$abonnement->offre}.nom", $abonnement->offre),
            'montant' => CurrencyFormatter::format($abonnement->montant),
            'statut' => $abonnement->statut,
            'statut_label' => $isExpired ? Libelle::libelle('expire') : match ($abonnement->statut) {
                Abonnement::STATUT_ACTIF => Libelle::statutAbonnement(Abonnement::STATUT_ACTIF),
                Abonnement::STATUT_EN_ATTENTE => Libelle::statutAbonnement(Abonnement::STATUT_EN_ATTENTE),
                Abonnement::STATUT_REFUSE => Libelle::statutAbonnement(Abonnement::STATUT_REFUSE),
                Abonnement::STATUT_EXPIRE => Libelle::statutAbonnement(Abonnement::STATUT_EXPIRE),
                default => $abonnement->statut,
            },
            'reference' => $abonnement->reference_paiement,
            'debut' => $abonnement->debut?->format('d/m/Y'),
            'fin' => $abonnement->fin?->format('d/m/Y'),
            // Jours restants d'une formule active, pour l'affichage de l'echeance.
            'jours_restants' => $abonnement->statut === Abonnement::STATUT_ACTIF && $abonnement->fin && $abonnement->fin->isFuture()
                ? (int) ceil(now()->diffInHours($abonnement->fin) / 24)
                : null,
            'created_at' => $abonnement->created_at?->format('d/m/Y'),
        ];
    }
}
