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
    /**
     * Nombre d'elements affiches par page dans les listes paginees.
     */
    private const PAR_PAGE = 20;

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
                ['label' => Libelle::libelle('professionnels'), 'value' => (string) User::where('role', 'prestataire')->count()],
                ['label' => Libelle::libelle('clients'), 'value' => (string) User::where('role', 'client')->count()],
                ['label' => Libelle::libelle('reservations'), 'value' => (string) Commande::count()],
                [
                    'label' => Libelle::libelle('chiffre_affaires_encaisse'),
                    'value' => CurrencyFormatter::format(
                        (int) Paiement::whereIn('statut', Paiement::STATUTS_PAYES)->sum('montant')
                    ),
                ],
                [
                    'label' => Libelle::libelle('reservations_aujourdhui'),
                    'value' => (string) Commande::whereDate('date_rendez_vous', Carbon::today())->count(),
                ],
                [
                    'label' => Libelle::libelle('fiches_a_valider'),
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
                'note' => $notes->get((string) $profil->user_id)['note'] ?? null,
                'nombre_avis' => $notes->get((string) $profil->user_id)['nombre'] ?? 0,
            ])->all(),
            'recentOrders' => $this->commandesRecentes(6),
        ]);
    }

    /**
     * Annuaire des professionnels, pagine cote serveur.
     *
     * Le paginateur est serialise par Inertia : la page consomme
     * `prestataires.data` et `prestataires.links`.
     */
    public function prestataires(): Response
    {
        $prestataires = PrestataireProfile::query()
            ->with('user')
            ->orderByDesc('statut_validation')
            ->latest()
            ->paginate(self::PAR_PAGE)
            ->withQueryString();

        $notes = NoteAvis::parPrestataires(
            $prestataires->getCollection()->pluck('user_id')->all()
        );

        return Inertia::render('Admin/Prestataires', [
            'prestataires' => $prestataires->through(fn (PrestataireProfile $profil) => [
                'id' => $profil->user_id,
                'nom' => $profil->nom_salon ?: $profil->user?->name,
                'ville' => $profil->ville ?: '—',
                'quartier' => $profil->quartier,
                'type' => Libelle::typeProfessionnel($profil->type_professionnel),
                'statut' => Libelle::statutValidation($profil->statut_validation),
                'statut_brut' => $profil->statut_validation,
                'note' => $notes->get((string) $profil->user_id)['note'] ?? null,
                'nombre_avis' => $notes->get((string) $profil->user_id)['nombre'] ?? 0,
                'inscrit_le' => Libelle::date($profil->created_at),
            ]),
        ]);
    }

    /**
     * Toutes les reservations, paginees cote serveur.
     *
     * Le paginateur est serialise par Inertia : la page consomme
     * `commandes.data` et `commandes.links`.
     */
    public function commandes(): Response
    {
        $commandes = Commande::query()
            ->with(['client', 'prestataire.prestataireProfile'])
            ->latest('date_rendez_vous')
            ->paginate(self::PAR_PAGE)
            ->withQueryString();

        return Inertia::render('Admin/Commandes', [
            'summary' => [
                ['label' => Libelle::libelle('reservations_aujourdhui'), 'value' => (string) Commande::whereDate('date_rendez_vous', Carbon::today())->count()],
                ['label' => Libelle::libelle('confirmees'), 'value' => (string) Commande::where('statut', Commande::STATUT_CONFIRMEE)->count()],
                ['label' => Libelle::libelle('en_attente'), 'value' => (string) Commande::where('statut', Commande::STATUT_EN_ATTENTE)->count()],
                ['label' => Libelle::libelle('annulees'), 'value' => (string) Commande::where('statut', Commande::STATUT_ANNULEE)->count()],
                ['label' => Libelle::libelle('total_reservations'), 'value' => (string) Commande::count()],
            ],
            'commandes' => $commandes->through(fn (Commande $commande) => [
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
            ]),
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
