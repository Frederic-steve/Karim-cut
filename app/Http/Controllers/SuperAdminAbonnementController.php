<?php

namespace App\Http\Controllers;

use App\Models\Abonnement;
use App\Notifications\AbonnementModifieNotification;
use App\Support\ActivationAbonnement;
use App\Support\CurrencyFormatter;
use App\Support\Libelle;
use App\Support\Notificateur;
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

    /**
     * Nombre de mois maximum ajoutable par une prolongation.
     */
    private const PROLONGATION_MAX_MOIS = 24;

    public function index(): Response
    {
        $query = Abonnement::query();

        $abonnements = Abonnement::query()
            ->with(['prestataire.prestataireProfile', 'validateur'])
            ->latest()
            ->paginate(self::PAR_PAGE)
            ->withQueryString();

        return Inertia::render('SuperAdmin/Abonnements', [
            // Les formules disponibles proviennent de la configuration
            // serveur : le navigateur ne propose que ce que l'administration
            // a decide de vendre.
            'formules' => collect(config('abonnements.plans'))
                ->map(fn (array $formule, string $code) => [
                    'code' => $code,
                    'nom' => $formule['nom'],
                    'prix' => $formule['prix'],
                    'prix_formate' => CurrencyFormatter::format($formule['prix']),
                    // Duree d'une periode : un mois pour les offres payantes,
                    // sans limite pour l'offre gratuite.
                    'payante' => (int) $formule['prix'] > 0,
                    // Effectifs calcules sur tous les abonnements, pas sur la
                    // seule page affichee.
                    'actifs' => Abonnement::query()->where('offre', $code)
                        ->where('statut', Abonnement::STATUT_ACTIF)
                        ->where(fn ($active) => $active->whereNull('fin')->orWhere('fin', '>', now()))
                        ->count(),
                    'en_attente' => Abonnement::query()->where('offre', $code)
                        ->where('statut', Abonnement::STATUT_EN_ATTENTE)
                        ->count(),
                ])
                ->values()
                ->all(),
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
                'offre_code' => $abonnement->offre,
                'montant' => CurrencyFormatter::format($abonnement->montant),
                'statut' => $abonnement->statut,
                'moyen_paiement' => $abonnement->moyen_paiement ? Libelle::moyenPaiement($abonnement->moyen_paiement) : '—',
                'reference' => $abonnement->reference_paiement ?? '—',
                'date' => $abonnement->created_at?->format('d/m/Y H:i'),
                'debut' => $abonnement->debut?->format('d/m/Y'),
                'fin' => $abonnement->fin?->format('d/m/Y'),
                'jours_restants' => $abonnement->statut === Abonnement::STATUT_ACTIF && $abonnement->fin?->isFuture()
                    ? (int) ceil(now()->diffInHours($abonnement->fin) / 24)
                    : null,
                'modifiable' => $abonnement->statut === Abonnement::STATUT_EN_ATTENTE,
                // La prolongation et le changement de formule ne portent que
                // sur un abonnement deja arbitre : une demande en attente
                // passe d'abord par la validation ou le refus.
                // L'offre gratuite n'a pas de limite de temps : elle n'est
                // pas prolongeable.
                'prolongeable' => ($abonnement->statut === Abonnement::STATUT_ACTIF
                    || $abonnement->statut === Abonnement::STATUT_EXPIRE)
                    && $abonnement->offre !== 'free',
                'formule_modifiable' => $abonnement->statut === Abonnement::STATUT_ACTIF
                    || $abonnement->statut === Abonnement::STATUT_EXPIRE,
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
                // Meme regle que la confirmation d'un paiement automatique.
                ActivationAbonnement::activer($abonnement, Auth::id());

                return;
            }

            $abonnement->update([
                'statut' => Abonnement::STATUT_REFUSE,
                'valide_par' => Auth::id(),
                'debut' => null,
                'fin' => null,
            ]);
        });

        return back()->with(
            'success',
            $validated['statut'] === 'actif'
                ? Libelle::message('abonnement_active', [], 'L’abonnement est activé pour un mois.')
                : Libelle::message('abonnement_refuse', [], 'La demande d’abonnement a été refusée.')
        );
    }

    /**
     * Prolonger un abonnement en cours, ou renouveler un abonnement echu.
     *
     * La prolongation est une decision commerciale de l'administration : elle
     * etend la periode de couverture du professionnel. Le prix de la formule
     * ne change pas (c'est celui qui a ete valide) : le revenu mensuel
     * affiche reste donc exact.
     *
     * L'offre gratuite n'a pas de limite de temps : elle n'est pas
     * prolongeable. Une demande encore en attente passe par la validation ou
     * le refus, jamais par la prolongation.
     */
    public function prolonger(Request $request, Abonnement $abonnement): RedirectResponse
    {
        $validated = $request->validate([
            'mois' => ['required', 'integer', 'min:1', 'max:'.self::PROLONGATION_MAX_MOIS],
        ]);

        $mois = (int) $validated['mois'];

        DB::transaction(function () use ($abonnement, $mois): void {
            $ligne = Abonnement::query()->whereKey($abonnement->id)->lockForUpdate()->firstOrFail();

            abort_unless(
                in_array($ligne->statut, [Abonnement::STATUT_ACTIF, Abonnement::STATUT_EXPIRE], true),
                409
            );
            abort_if($ligne->offre === 'free', 409);

            // Un abonnement echu est renouvele a partir de today : la
            // nouvelle periode commence maintenant.
            $renouvellement = $ligne->statut === Abonnement::STATUT_EXPIRE;

            $debut = $renouvellement ? now() : $ligne->debut;
            $fin = $renouvellement
                ? now()->addMonths($mois)
                : $ligne->fin?->copy()->addMonths($mois);

            $ligne->update([
                'statut' => Abonnement::STATUT_ACTIF,
                'debut' => $debut,
                'fin' => $fin,
                'valide_par' => Auth::id(),
            ]);
        });

        // L'instance memorisee est restee figee pendant la transaction :
        // on la recharge pour notifier la nouvelle echeance.
        $abonnement->refresh();

        $this->prevenirProfessionnel($abonnement, AbonnementModifieNotification::TYPE_PROLONGATION);

        return back()->with(
            'success',
            Libelle::message(
                'abonnement_prolonge',
                ['mois' => $mois],
                'L’abonnement a été prolongé de '.$mois.' mois.'
            )
        );
    }

    /**
     * Changer la formule d'un abonnement.
     *
     * Le montant est toujours recalcule par le serveur, a partir de la
     * configuration des formules : le navigateur ne peut pas proposer un
     * prix. La periode repart de la date du jour.
     */
    public function changerFormule(Request $request, Abonnement $abonnement): RedirectResponse
    {
        $formules = config('abonnements.plans');

        $validated = $request->validate([
            'offre' => ['required', 'string', Rule::in(array_keys($formules))],
        ]);

        $offre = $validated['offre'];

        if ($offre === $abonnement->offre) {
            return back()->with('error', Libelle::message(
                'abonnement_formule_identique',
                ['offre' => config("abonnements.plans.{$offre}.nom", $offre)],
                'Le professionnel est déjà sur cette formule.'
            ));
        }

        DB::transaction(function () use ($abonnement, $offre, $formules): void {
            $ligne = Abonnement::query()->whereKey($abonnement->id)->lockForUpdate()->firstOrFail();

            abort_unless(
                in_array($ligne->statut, [Abonnement::STATUT_ACTIF, Abonnement::STATUT_EXPIRE], true),
                409
            );

            // Un professionnel n'a qu'une formule active a la fois : les
            // autres abonnements actifs du meme compte sont clos.
            Abonnement::query()
                ->where('prestataire_id', $ligne->prestataire_id)
                ->where('id', '!=', $ligne->id)
                ->where('statut', Abonnement::STATUT_ACTIF)
                ->update(['statut' => Abonnement::STATUT_EXPIRE, 'fin' => now()]);

            $debut = now();
            $fin = $offre === 'free' ? null : $debut->copy()->addMonth();

            $ligne->update([
                'offre' => $offre,
                'montant' => (int) $formules[$offre]['prix'],
                'statut' => Abonnement::STATUT_ACTIF,
                'debut' => $debut,
                'fin' => $fin,
                'valide_par' => Auth::id(),
            ]);
        });

        $abonnement->refresh();

        $this->prevenirProfessionnel($abonnement, AbonnementModifieNotification::TYPE_FORMULE);

        return back()->with(
            'success',
            Libelle::message(
                'abonnement_formule_changee',
                ['offre' => config("abonnements.plans.{$offre}.nom", $offre)],
                'La formule de l’abonnement a été changée.'
            )
        );
    }

    /**
     * Prevenir le professionnel que son abonnement a ete modifie.
     *
     * L'envoi ne doit jamais faire echouer l'action metier : il est
     * encapsule par le notificateur, qui journalise les echecs.
     */
    private function prevenirProfessionnel(Abonnement $abonnement, string $type): void
    {
        $prestataire = $abonnement->prestataire;

        if (! $prestataire) {
            return;
        }

        Notificateur::envoyer($prestataire, new AbonnementModifieNotification(
            type: $type,
            offre: config("abonnements.plans.{$abonnement->offre}.nom", $abonnement->offre),
            montant: CurrencyFormatter::format($abonnement->montant),
            echeance: $abonnement->fin?->format('d/m/Y') ?? '—',
            url: route('prestataire.abonnements'),
        ));
    }
}
