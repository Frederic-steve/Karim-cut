<?php

namespace App\Http\Controllers;

use App\Models\Abonnement;
use App\Models\PaiementAbonnement;
use App\Notifications\AbonnementModifieNotification;
use App\Support\ActivationAbonnement;
use App\Support\CurrencyFormatter;
use App\Support\Libelle;
use App\Support\MobileMoney\MobileMoney;
use App\Support\MobileMoney\PaiementRefuse;
use App\Support\Notificateur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Paiement automatique d'un abonnement par Mobile Money.
 *
 * Le professionnel choisit sa formule, son operateur et son numero ; la
 * plateforme demande le paiement au fournisseur, qui envoie une invite sur
 * le telephone. L'abonnement n'est active qu'a la reception de la
 * confirmation du fournisseur, jamais sur la seule parole du navigateur.
 *
 * Tant que `MobileMoney::disponible()` est faux (aucun compte marchand),
 * ces routes repondent 404 et le parcours manuel reste en place.
 */
class PaiementAbonnementController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless(MobileMoney::disponible(), 404);

        $plans = config('abonnements.plans');
        $payantes = array_keys(array_filter($plans, fn (array $plan) => (int) $plan['prix'] > 0));

        $validated = $request->validate([
            'offre' => ['required', 'string', Rule::in($payantes)],
            'operateur' => ['required', 'string', Rule::in(config('mobile_money.operateurs'))],
            'numero' => ['required', 'string', 'max:20'],
        ]);

        $numero = MobileMoney::normaliser($validated['numero']);

        if ($numero === null) {
            return back()->withErrors(['numero' => Libelle::message(
                'numero_mobile_money_invalide',
                [],
                'Saisissez un numéro camerounais à 9 chiffres, par exemple 6XX XX XX XX.'
            )]);
        }

        $user = $request->user();
        $offre = $validated['offre'];

        $paiement = DB::transaction(function () use ($user, $offre, $plans, $validated, $numero): ?PaiementAbonnement {
            $occupe = $user->abonnements()
                ->where(fn ($query) => $query
                    ->where('statut', Abonnement::STATUT_EN_ATTENTE)
                    ->orWhere(fn ($active) => $active
                        ->where('statut', Abonnement::STATUT_ACTIF)
                        ->where('offre', '!=', 'free')
                        ->where(fn ($periode) => $periode->whereNull('fin')->orWhere('fin', '>', now()))))
                ->lockForUpdate()
                ->exists();

            if ($occupe) {
                return null;
            }

            $reference = (string) Str::uuid();

            // Le montant vient de la configuration, jamais du navigateur.
            $abonnement = $user->abonnements()->create([
                'offre' => $offre,
                'montant' => $plans[$offre]['prix'],
                'statut' => Abonnement::STATUT_EN_ATTENTE,
                'moyen_paiement' => $validated['operateur'],
                'reference_paiement' => $reference,
            ]);

            return PaiementAbonnement::create([
                'abonnement_id' => $abonnement->id,
                'prestataire_id' => $user->id,
                'operateur' => $validated['operateur'],
                'numero_masque' => MobileMoney::masquer($numero),
                'montant' => $abonnement->montant,
                'reference' => $reference,
                'statut' => PaiementAbonnement::STATUT_EN_ATTENTE,
            ]);
        });

        if ($paiement === null) {
            return back()->withErrors([
                'offre' => 'Une offre active ou une demande en attente existe déjà sur votre compte.',
            ]);
        }

        try {
            $paiement->update([
                'reference_fournisseur' => MobileMoney::passerelle()->demanderPaiement($paiement, $numero),
            ]);
        } catch (PaiementRefuse $e) {
            Log::warning('Paiement Mobile Money refuse', ['reference' => $paiement->reference, 'motif' => $e->getMessage()]);

            // Rien n'a ete preleve : la demande est retiree pour que le
            // professionnel puisse recommencer.
            DB::transaction(function () use ($paiement): void {
                $abonnement = $paiement->abonnement;
                $paiement->delete();
                $abonnement?->delete();
            });

            return back()->withErrors(['numero' => Libelle::message(
                'abonnement_paiement_refuse',
                [],
                'Le paiement n’a pas pu être lancé. Vérifiez le numéro et réessayez.'
            )]);
        }

        return back()->with('success', Libelle::message(
            'abonnement_paiement_demande',
            ['montant' => CurrencyFormatter::format($paiement->montant)],
            'Validez le paiement sur votre téléphone. Votre formule s’activera dès sa réception.'
        ));
    }

    /**
     * Confirmation envoyee par le fournisseur (serveur a serveur).
     *
     * Authentifiee par la passerelle (signature), idempotente : une
     * confirmation recue deux fois n'active l'abonnement qu'une fois.
     */
    public function notification(Request $request): JsonResponse
    {
        abort_unless(MobileMoney::disponible(), 404);

        $confirmation = MobileMoney::passerelle()->lireConfirmation($request);

        abort_if($confirmation === null, 403);

        $active = DB::transaction(function () use ($confirmation): ?Abonnement {
            $paiement = PaiementAbonnement::query()
                ->where('reference', $confirmation->reference)
                ->lockForUpdate()
                ->first();

            if (! $paiement || $paiement->statut !== PaiementAbonnement::STATUT_EN_ATTENTE) {
                return null;
            }

            $abonnement = Abonnement::query()->whereKey($paiement->abonnement_id)->lockForUpdate()->first();

            // Paiement refuse, ou montant percu different du prix : rien n'est active.
            if (! $confirmation->reussi || $confirmation->montant !== $paiement->montant) {
                $paiement->update([
                    'statut' => PaiementAbonnement::STATUT_ECHOUE,
                    'reference_fournisseur' => $confirmation->referenceFournisseur ?? $paiement->reference_fournisseur,
                ]);

                if ($abonnement?->statut === Abonnement::STATUT_EN_ATTENTE) {
                    $abonnement->update(['statut' => Abonnement::STATUT_REFUSE]);
                }

                if ($confirmation->reussi) {
                    Log::error('Montant Mobile Money inattendu', [
                        'reference' => $paiement->reference,
                        'attendu' => $paiement->montant,
                        'recu' => $confirmation->montant,
                    ]);
                }

                return null;
            }

            $paiement->update([
                'statut' => PaiementAbonnement::STATUT_REUSSI,
                'reference_fournisseur' => $confirmation->referenceFournisseur ?? $paiement->reference_fournisseur,
                'confirme_le' => now(),
            ]);

            if ($abonnement?->statut !== Abonnement::STATUT_EN_ATTENTE) {
                return null;
            }

            ActivationAbonnement::activer($abonnement);

            return $abonnement->fresh();
        });

        if ($active?->prestataire) {
            Notificateur::envoyer($active->prestataire, new AbonnementModifieNotification(
                type: AbonnementModifieNotification::TYPE_PAIEMENT,
                offre: config("abonnements.plans.{$active->offre}.nom", $active->offre),
                montant: CurrencyFormatter::format($active->montant),
                echeance: $active->fin?->format('d/m/Y') ?? '—',
                url: route('prestataire.abonnements'),
            ));
        }

        return response()->json(['recu' => true]);
    }
}
