<?php

namespace App\Http\Controllers;

use App\Models\Paiement;
use App\Models\Commande;
use App\Models\PrestataireProfile;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\PrestataireValidationNotification;
use App\Support\CurrencyFormatter;
use App\Support\Libelle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SuperAdminDashboardController extends Controller
{
    private const PAID_STATUSES = ['payé', 'paye', 'paid'];

    public function index(): Response
    {
        $monthStart = now()->startOfMonth();
        $paymentsThisMonth = Paiement::query()
            ->whereIn('statut', self::PAID_STATUSES)
            ->where('created_at', '>=', $monthStart);

        return Inertia::render('SuperAdmin/Dashboard', [
            'stats' => [
                ['label' => 'Clients', 'value' => (string) User::query()->where('role', 'client')->count()],
                ['label' => 'Prestataires', 'value' => (string) User::query()->where('role', 'prestataire')->count()],
                ['label' => 'En attente de validation', 'value' => (string) PrestataireProfile::query()->where('statut_validation', 'en_attente')->count()],
                ['label' => 'Commandes ce mois', 'value' => (string) \App\Models\Commande::query()->where('created_at', '>=', $monthStart)->count()],
                ['label' => 'Paiements encaissés ce mois', 'value' => CurrencyFormatter::format((clone $paymentsThisMonth)->sum('montant'))],
                ['label' => 'Commissions ce mois', 'value' => CurrencyFormatter::format((clone $paymentsThisMonth)->sum('commission'))],
            ],
            'commissionRate' => (float) Setting::valueFor('commission_plateforme', 5),
            'recentPayments' => Paiement::query()
                ->with(['client', 'prestataire.prestataireProfile'])
                ->whereIn('statut', self::PAID_STATUSES)
                ->latest()
                ->limit(8)
                ->get()
                ->map(fn (Paiement $paiement) => [
                    'id' => $paiement->id,
                    'reference' => $paiement->reference ?? 'KC-' . $paiement->id,
                    'client' => $paiement->client?->name ?? 'Client supprimé',
                    'prestataire' => $paiement->prestataire?->prestataireProfile?->nom_salon
                        ?? $paiement->prestataire?->name
                        ?? 'Prestataire supprimé',
                    'montant' => CurrencyFormatter::format($paiement->montant),
                    'commission' => CurrencyFormatter::format($paiement->commission),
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
                    'client' => $commande->client?->name ?? 'Client supprimé',
                    'prestataire' => $commande->prestataire?->prestataireProfile?->nom_salon
                        ?? $commande->prestataire?->name
                        ?? 'Prestataire supprimé',
                    'service' => $commande->nom_service,
                    'date' => Libelle::dateHeure($commande->date_rendez_vous),
                    'lieu' => $commande->lieu_prestation === 'domicile' ? 'Domicile' : 'Salon',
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
            'statut_validation' => ['required', \Illuminate\Validation\Rule::in(['valide', 'refuse'])],
        ]);

        $profile = $prestataire->prestataireProfile;
        abort_unless($profile, 404);
        abort_unless($profile->statut_validation === 'en_attente', 409);

        $profile->update(['statut_validation' => $validated['statut_validation']]);

        $prestataire->notify(new PrestataireValidationNotification($validated['statut_validation'] === 'valide'));

        return back()->with('success', $validated['statut_validation'] === 'valide'
            ? 'Le profil professionnel a été validé.'
            : 'Le profil professionnel a été refusé.');
    }

    public function updateCommission(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'commission' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        Setting::query()->updateOrCreate(
            ['key' => 'commission_plateforme'],
            ['value' => number_format((float) $validated['commission'], 2, '.', '')],
        );

        return redirect()->back()->with('success', 'La commission globale a été mise à jour.');
    }

}
