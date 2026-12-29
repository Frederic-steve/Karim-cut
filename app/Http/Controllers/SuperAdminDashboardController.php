<?php

namespace App\Http\Controllers;

use App\Models\Abonnement;
use App\Models\Commande;
use App\Models\Paiement;
use App\Models\PrestataireProfile;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\PrestataireValidationNotification;
use App\Support\CurrencyFormatter;
use App\Support\Libelle;
use App\Support\Notificateur;
use App\Support\ReglagesPlateforme;
use App\Support\RevenusProfessionnel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SuperAdminDashboardController extends Controller
{
    public function index(): Response
    {
        $monthStart = now()->startOfMonth();
        $paymentsThisMonth = Paiement::query()
            ->whereIn('statut', Paiement::STATUTS_PAYES)
            ->where('created_at', '>=', $monthStart);

        // Les commissions encaissees et celles qui restent a recouvrer ne se
        // confondent pas (spec §19) : le canal `collecteur` fait passer
        // l'argent par la plateforme, le canal `direct` laisse le montant
        // chez le professionnel.
        $collecteCeMois = (clone $paymentsThisMonth)->where('canal', Paiement::CANAL_COLLECTEUR);
        $directCeMois = (clone $paymentsThisMonth)->where(function ($query) {
            $query->where('canal', '!=', Paiement::CANAL_COLLECTEUR)->orWhereNull('canal');
        });

        return Inertia::render('SuperAdmin/Dashboard', [
            'stats' => [
                ['label' => Libelle::libelle('clients'), 'value' => (string) User::query()->where('role', 'client')->count(), 'tone' => 'neutral'],
                ['label' => Libelle::libelle('professionnels'), 'value' => (string) User::query()->where('role', 'prestataire')->count(), 'tone' => 'brand'],
                ['label' => Libelle::libelle('en_attente_validation'), 'value' => (string) PrestataireProfile::query()->where('statut_validation', 'en_attente')->count(), 'tone' => 'warning'],
                ['label' => Libelle::libelle('commandes_ce_mois'), 'value' => (string) Commande::query()->where('created_at', '>=', $monthStart)->count(), 'tone' => 'neutral'],
                ['label' => Libelle::libelle('paiements_encaisse_ce_mois'), 'value' => CurrencyFormatter::format((clone $collecteCeMois)->sum('montant')), 'tone' => 'success'],
                ['label' => Libelle::libelle('commissions_encaissees_ce_mois'), 'value' => CurrencyFormatter::format((clone $collecteCeMois)->sum('commission')), 'tone' => 'success'],
                ['label' => Libelle::libelle('reglements_au_salon_ce_mois'), 'value' => CurrencyFormatter::format((clone $directCeMois)->sum('montant')), 'tone' => 'neutral'],
            ],
            // Le taux est lu comme un nombre : la colonne du reglage est un texte.
            // Demandes d'abonnement a valider (parcours manuel).
            'pendingSubscriptions' => Abonnement::query()->where('statut', Abonnement::STATUT_EN_ATTENTE)->count(),
            'commissionRate' => ReglagesPlateforme::commission(),
            // Reglages financiers de la plateforme (commission, numeros collecteurs).
            'reglages' => ReglagesPlateforme::tous(),
            'recentPayments' => Paiement::query()
                ->with(['client', 'prestataire.prestataireProfile'])
                ->whereIn('statut', Paiement::STATUTS_PAYES)
                ->latest()
                ->limit(8)
                ->get()
                ->map(fn (Paiement $paiement) => [
                    'id' => $paiement->id,
                    'reference' => $paiement->reference ?? 'KC-'.$paiement->id,
                    'client' => $paiement->client?->name ?? Libelle::libelle('client_supprime'),
                    'prestataire' => $paiement->prestataire?->prestataireProfile?->nom_salon
                        ?? $paiement->prestataire?->name
                        ?? Libelle::libelle('prestataire_supprime'),
                    'montant' => CurrencyFormatter::format($paiement->montant),
                    // Seuls les reglements collectes portent une commission
                    // reellement prelevee (spec §19, modele A).
                    'commission' => CurrencyFormatter::format(RevenusProfessionnel::commissionApplicable($paiement)),
                    'moyen' => Libelle::moyenPaiement($paiement->moyen_paiement),
                    'date' => Libelle::dateHeure($paiement->created_at),
                ])
                ->all(),
            'pendingProviders' => PrestataireProfile::query()
                ->with('user:id,name,email,adresse')
                ->where('statut_validation', 'en_attente')
                ->latest()
                ->limit(12)
                ->get()
                ->map(fn (PrestataireProfile $profile) => [
                    'id' => $profile->user_id,
                    'nom' => $profile->nom_salon ?: $profile->user?->name,
                    'email' => $profile->user?->email,
                    'ville' => $profile->ville ?: $profile->user?->adresse,
                    'metier' => Libelle::typeProfessionnel($profile->type_professionnel),
                    'metier_brut' => $profile->type_professionnel,
                ])
                ->all(),
            'recentBookings' => Commande::query()
                ->with(['client:id,name', 'prestataire.prestataireProfile'])
                ->latest()
                ->limit(12)
                ->get()
                ->map(fn (Commande $commande) => [
                    'id' => $commande->id,
                    'client' => $commande->client?->name ?? Libelle::libelle('client_supprime'),
                    'prestataire' => $commande->prestataire?->prestataireProfile?->nom_salon
                        ?? $commande->prestataire?->name
                        ?? Libelle::libelle('prestataire_supprime'),
                    'service' => $commande->nom_service,
                    'date' => Libelle::dateHeure($commande->date_rendez_vous),
                    'lieu' => $commande->lieu_prestation === 'domicile' ? Libelle::libelle('domicile') : Libelle::libelle('salon'),
                    'montant' => CurrencyFormatter::format($commande->montant_total),
                    'statut' => $commande->statut,
                    'statut_libelle' => Libelle::statutCommande($commande->statut),
                ])
                ->all(),
        ]);
    }

    public function updatePrestataireValidation(Request $request, User $prestataire): RedirectResponse
    {
        abort_unless($prestataire->role === 'prestataire', 404);
        $validated = $request->validate([
            'statut_validation' => ['required', Rule::in(['valide', 'refuse'])],
        ]);

        $profile = $prestataire->prestataireProfile;
        abort_unless($profile, 404);
        abort_unless($profile->statut_validation === 'en_attente', 409);

        $profile->update(['statut_validation' => $validated['statut_validation']]);

        // La notification interne est creee avant l'e-mail : si le transport
        // mail echoue, le professionnel est quand meme prevenu dans la cloche.
        Notificateur::envoyer(
            $prestataire,
            new PrestataireValidationNotification($validated['statut_validation'] === 'valide'),
        );

        return back()->with('success', $validated['statut_validation'] === 'valide'
            ? Libelle::message('profil_valide', [], 'Le profil professionnel a été validé.')
            : Libelle::message('profil_refuse', [], 'Le profil professionnel a été refusé.'));
    }

    public function updateCommission(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'commission' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        // La valeur est stockee sous une forme numerique canonique (« 7.5 »,
        // « 5 », « 12.25 ») : la colonne du reglage est un texte, elle ne doit
        // pas contenir de formatage localise ni de zéros inutiles.
        $taux = round((float) $validated['commission'], 2);
        $valeur = rtrim(rtrim(number_format($taux, 2, '.', ''), '0'), '.');

        Setting::query()->updateOrCreate(
            ['key' => ReglagesPlateforme::CLE_COMMISSION],
            ['value' => $valeur],
        );

        return redirect()->back()->with(
            'success',
            Libelle::message('commission_mise_a_jour', [], 'La commission globale a été mise à jour.')
        );
    }
}
