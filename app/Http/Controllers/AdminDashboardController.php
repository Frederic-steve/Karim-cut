<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Paiement;
use App\Models\PrestataireProfile;
use App\Models\User;
use App\Support\CurrencyFormatter;
use App\Support\Libelle;
use App\Support\NoteAvis;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tableau de bord administrateur.
 *
 * Toutes les statistiques sont calculees a partir des donnees reelles de la
 * plateforme : aucune valeur n'est codee en dur.
 */
class AdminDashboardController extends Controller
{
    public function index(): Response
    {
        $prestataires = PrestataireProfile::query()
            ->with('user')
            ->latest()
            ->limit(8)
            ->get();

        $notes = NoteAvis::parPrestataires($prestataires->pluck('user_id')->all());

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                ['label' => 'Professionnels', 'value' => (string) User::where('role', 'prestataire')->count()],
                ['label' => 'Clients', 'value' => (string) User::where('role', 'client')->count()],
                ['label' => 'Réservations', 'value' => (string) Commande::count()],
                [
                    'label' => 'Chiffre d’affaires encaissé',
                    'value' => CurrencyFormatter::format(
                        (int) Paiement::whereIn('statut', Paiement::STATUTS_PAYES)->sum('montant')
                    ),
                ],
                [
                    'label' => 'Réservations aujourd’hui',
                    'value' => (string) Commande::whereDate('date_rendez_vous', Carbon::today())->count(),
                ],
                [
                    'label' => 'Fiches à valider',
                    'value' => (string) PrestataireProfile::where('statut_validation', 'en_attente')->count(),
                ],
            ],
            'prestataires' => $prestataires->map(fn (PrestataireProfile $profil) => [
                'id' => $profil->user_id,
                'nom' => $profil->nom_salon ?: $profil->user?->name,
                'ville' => $profil->ville ?: '—',
                'type' => Libelle::typeProfessionnel($profil->type_professionnel),
                'statut' => Libelle::statutValidation($profil->statut_validation),
                'statut_brut' => $profil->statut_validation,
                'note' => $notes->get((string) $profil->user_id)['note'],
                'nombre_avis' => $notes->get((string) $profil->user_id)['nombre'] ?? 0,
            ])->all(),
            'recentOrders' => $this->commandesRecentes(6),
        ]);
    }

    public function prestataires(): Response
    {
        $prestataires = PrestataireProfile::query()
            ->with('user')
            ->orderByDesc('statut_validation')
            ->latest()
            ->get();

        $notes = NoteAvis::parPrestataires($prestataires->pluck('user_id')->all());

        return Inertia::render('Admin/Prestataires', [
            'prestataires' => $prestataires->map(fn (PrestataireProfile $profil) => [
                'id' => $profil->user_id,
                'nom' => $profil->nom_salon ?: $profil->user?->name,
                'ville' => $profil->ville ?: '—',
                'quartier' => $profil->quartier,
                'type' => Libelle::typeProfessionnel($profil->type_professionnel),
                'statut' => Libelle::statutValidation($profil->statut_validation),
                'statut_brut' => $profil->statut_validation,
                'note' => $notes->get((string) $profil->user_id)['note'],
                'nombre_avis' => $notes->get((string) $profil->user_id)['nombre'] ?? 0,
                'inscrit_le' => Libelle::date($profil->created_at),
            ])->all(),
        ]);
    }

    public function commandes(): Response
    {
        $commandes = Commande::query()
            ->with(['client', 'prestataire.prestataireProfile'])
            ->latest('date_rendez_vous')
            ->limit(50)
            ->get();

        return Inertia::render('Admin/Commandes', [
            'summary' => [
                ['label' => 'Réservations aujourd’hui', 'value' => (string) Commande::whereDate('date_rendez_vous', Carbon::today())->count()],
                ['label' => 'Confirmées', 'value' => (string) Commande::where('statut', Commande::STATUT_CONFIRMEE)->count()],
                ['label' => 'En attente', 'value' => (string) Commande::where('statut', Commande::STATUT_EN_ATTENTE)->count()],
                ['label' => 'Annulées', 'value' => (string) Commande::where('statut', Commande::STATUT_ANNULEE)->count()],
                ['label' => 'Total reservations', 'value' => (string) Commande::count()],
            ],
            'commandes' => $commandes->map(fn (Commande $commande) => [
                'id' => $commande->id,
                'client' => $commande->client?->name ?? 'Client',
                'prestataire' => $commande->prestataire?->prestataireProfile?->nom_salon
                    ?? $commande->prestataire?->name
                    ?? 'Prestataire',
                'service' => $commande->nom_service,
                'date' => Libelle::dateHeure($commande->date_rendez_vous),
                'montant' => CurrencyFormatter::format((int) ($commande->montant_total ?? 0)),
                'statut' => Libelle::statutCommande($commande->statut),
                'statut_brut' => $commande->statut,
            ])->all(),
        ]);
    }

    /**
     * Dernieres reservations, format commun aux differentes pages admin.
     */
    private function commandesRecentes(int $limite): array
    {
        return Commande::query()
            ->with(['client', 'prestataire.prestataireProfile'])
            ->latest('created_at')
            ->limit($limite)
            ->get()
            ->map(fn (Commande $commande) => [
                'id' => $commande->id,
                'client' => $commande->client?->name ?? 'Client',
                'prestataire' => $commande->prestataire?->prestataireProfile?->nom_salon
                    ?? $commande->prestataire?->name
                    ?? 'Prestataire',
                'service' => $commande->nom_service,
                'date' => Libelle::dateHeure($commande->date_rendez_vous),
                'montant' => CurrencyFormatter::format((int) ($commande->montant_total ?? 0)),
                'statut' => Libelle::statutCommande($commande->statut),
                'statut_brut' => $commande->statut,
            ])->all();
    }
}
