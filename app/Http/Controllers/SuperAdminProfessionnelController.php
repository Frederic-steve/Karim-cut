<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Employee;
use App\Models\Paiement;
use App\Models\PrestataireProfile;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use App\Support\CurrencyFormatter;
use App\Support\ImageFichier;
use App\Support\Libelle;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Espace super administration : consultation des fiches professionnelles.
 *
 * La fiche complete est consultee avant toute validation : le super
 * administrateur verifie l'identite, le contact, la localisation, le
 * catalogue et l'activite du professionnel avant d'approuver son profil.
 */
class SuperAdminProfessionnelController extends Controller
{
    /**
     * Statuts de validation acceptes par les filtres.
     *
     * @var list<string>
     */
    private const STATUTS = ['en_attente', 'valide', 'refuse'];

    /**
     * Liste des professionnels, filtres par nom / e-mail et par statut.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'statut' => ['nullable', Rule::in(self::STATUTS)],
        ]);

        $terme = trim((string) ($filters['q'] ?? ''));
        $statut = $filters['statut'] ?? null;

        $professionnels = User::query()
            ->with('prestataireProfile')
            ->withCount('services')
            ->where('role', 'prestataire')
            ->when($terme !== '', function ($query) use ($terme) {
                $query->where(function ($interne) use ($terme) {
                    $interne->where('name', 'like', "%{$terme}%")
                        ->orWhere('email', 'like', "%{$terme}%")
                        ->orWhereHas('prestataireProfile', fn ($profil) => $profil->where('nom_salon', 'like', "%{$terme}%"));
                });
            })
            ->when($statut !== null, fn ($query) => $query->whereHas(
                'prestataireProfile',
                fn ($profil) => $profil->where('statut_validation', $statut),
            ))
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (User $user) => $this->ligne($user));

        return Inertia::render('SuperAdmin/Professionnels', [
            'professionnels' => $professionnels,
            'filters' => [
                'q' => $terme,
                'statut' => $statut,
            ],
            'summary' => [
                'total' => (string) PrestataireProfile::query()->count(),
                'en_attente' => (string) PrestataireProfile::query()->where('statut_validation', 'en_attente')->count(),
                'valides' => (string) PrestataireProfile::query()->where('statut_validation', 'valide')->count(),
                'refuses' => (string) PrestataireProfile::query()->where('statut_validation', 'refuse')->count(),
            ],
        ]);
    }

    /**
     * Fiche complete d'un professionnel.
     */
    public function show(User $prestataire): Response
    {
        abort_unless($prestataire->role === 'prestataire', 404);

        $profil = $prestataire->prestataireProfile;
        abort_unless($profil, 404);

        $services = Service::query()
            ->where('prestataire_id', $prestataire->id)
            ->orderBy('prix')
            ->get();

        $avis = Review::query()
            ->with('client:id,name')
            ->where('prestataire_id', $prestataire->id)
            ->latest()
            ->limit(20)
            ->get();

        $commandes = Commande::query()
            ->with('client:id,name')
            ->where('prestataire_id', $prestataire->id)
            ->latest()
            ->limit(10)
            ->get();

        $paiementsEncaisses = Paiement::query()
            ->where('prestataire_id', $prestataire->id)
            ->whereIn('statut', Paiement::STATUTS_PAYES);

        $nombreAvis = Review::query()->where('prestataire_id', $prestataire->id)->count();
        $noteMoyenne = Review::query()->where('prestataire_id', $prestataire->id)->avg('note');

        $employes = Employee::query()
            ->where('prestataire_id', $prestataire->id)
            ->orderBy('nom')
            ->get();

        return Inertia::render('SuperAdmin/Professionnel', [
            'professionnel' => [
                'id' => $prestataire->id,
                'nom' => $profil->nom_salon ?: $prestataire->name,
                'nom_salon' => $profil->nom_salon,
                'email' => $prestataire->email,
                'telephone' => $prestataire->phone,
                'adresse' => $prestataire->adresse,
                'actif' => (bool) $prestataire->actif,
                'email_verifie' => $prestataire->email_verified_at !== null,
                'inscrit' => Libelle::dateHeure($prestataire->created_at),
                'metier' => Libelle::typeProfessionnel($profil->type_professionnel),
                'metier_brut' => $profil->type_professionnel,
                'statut' => $profil->statut_validation,
                'statut_libelle' => Libelle::statutValidation($profil->statut_validation),
                'statut_variant' => Libelle::statutValidationVariant($profil->statut_validation),
                'ville' => $profil->ville,
                'quartier' => $profil->quartier,
                'adresse_salon' => $profil->adresse_salon,
                'telephone_salon' => $profil->telephone_salon,
                'accepte_domicile' => (bool) $profil->accepte_domicile,
                'bio' => $profil->bio,
                'photo_vitrine' => ImageFichier::url($profil->photo_vitrine),
                'photos' => collect($profil->photos ?? [])
                    ->map(fn ($photo) => ImageFichier::url(is_array($photo) ? ($photo['path'] ?? null) : $photo))
                    ->filter()
                    ->values()
                    ->all(),
            ],
            'services' => $services->map(fn (Service $service) => [
                'id' => $service->id,
                'nom' => $service->nom_service,
                'description' => $service->description,
                'image' => ImageFichier::url($service->image),
                'prix' => CurrencyFormatter::format($service->prix),
                'duree' => $service->duree_minutes,
                'type' => $service->type_service === 'domicile' ? Libelle::libelle('a_domicile') : Libelle::libelle('au_salon'),
            ])->all(),
            'avis' => $avis->map(fn (Review $avis) => [
                'id' => $avis->id,
                'auteur' => $avis->client?->name ?? Libelle::libelle('client_supprime'),
                'note' => (int) $avis->note,
                'commentaire' => $avis->commentaire,
                'date' => Libelle::date($avis->created_at),
            ])->all(),
            'activite' => [
                'commandes' => (string) Commande::query()->where('prestataire_id', $prestataire->id)->count(),
                'paiements' => (string) (clone $paiementsEncaisses)->count(),
                'montant_encaisse' => CurrencyFormatter::format((clone $paiementsEncaisses)->sum('montant')),
                // Commission reellement prelevee par la plateforme : elle
                // n'existe que sur les reglements passes par le collecteur
                // (spec §19, modele A).
                'commission_generee' => CurrencyFormatter::format(
                    (clone $paiementsEncaisses)->where('canal', Paiement::CANAL_COLLECTEUR)->sum('commission')
                ),
                // Ce que le professionnel a gagne : la totalite du montant
                // sur un reglement au salon, le net apres commission sur un
                // reglement passe par le collecteur.
                'net_recu' => CurrencyFormatter::format(
                    (clone $paiementsEncaisses)->selectRaw(
                        'COALESCE(SUM(CASE WHEN canal = ? THEN montant_net ELSE montant END), 0) as revenu',
                        [Paiement::CANAL_COLLECTEUR]
                    )->value('revenu')
                ),
                'note_moyenne' => $noteMoyenne !== null ? number_format((float) $noteMoyenne, 1, ',', ' ') : '—',
                'nombre_avis' => (string) $nombreAvis,
                'employes' => (string) $employes->count(),
            ],
            'commandes' => $commandes->map(fn (Commande $commande) => [
                'id' => $commande->id,
                'client' => $commande->client?->name ?? Libelle::libelle('client_supprime'),
                'service' => $commande->nom_service,
                'date' => Libelle::dateHeure($commande->date_rendez_vous),
                'lieu' => $commande->lieu_prestation === 'domicile' ? Libelle::libelle('a_domicile') : Libelle::libelle('au_salon'),
                'montant' => CurrencyFormatter::format($commande->montant_total),
                'statut' => $commande->statut,
                'statut_libelle' => Libelle::statutCommande($commande->statut),
                'statut_variant' => Libelle::statutCommandeVariant($commande->statut),
            ])->all(),
            'employes' => $employes->map(fn (Employee $employe) => [
                'id' => $employe->id,
                'nom' => $employe->nom,
                'poste' => $employe->poste,
                'telephone' => $employe->telephone,
                'statut' => $employe->statut,
            ])->all(),
            'points_a_completer' => $this->pointsACompleter($prestataire, $profil, $services->count()),
        ]);
    }

    /**
     * Ligne de la liste des professionnels.
     *
     * @return array<string, mixed>
     */
    private function ligne(User $user): array
    {
        $profil = $user->prestataireProfile;

        return [
            'id' => $user->id,
            'nom' => $profil?->nom_salon ?: $user->name,
            'email' => $user->email,
            'telephone' => $user->phone,
            'metier' => Libelle::typeProfessionnel($profil?->type_professionnel),
            'ville' => $profil?->ville,
            'statut' => $profil?->statut_validation,
            'statut_libelle' => Libelle::statutValidation($profil?->statut_validation),
            'statut_variant' => Libelle::statutValidationVariant($profil?->statut_validation),
            'services' => (string) $user->services_count,
            'inscrit' => Libelle::date($user->created_at),
        ];
    }

    /**
     * Informations manquantes sur la fiche (aide a la decision).
     *
     * @return list<string>
     */
    private function pointsACompleter(User $prestataire, PrestataireProfile $profil, int $nombreServices): array
    {
        $points = [];

        if (! $profil->nom_salon) {
            $points[] = Libelle::libelle('point_nom_salon');
        }

        if (! $profil->type_professionnel) {
            $points[] = Libelle::libelle('point_metier');
        }

        if (! $profil->ville) {
            $points[] = Libelle::libelle('point_ville');
        }

        if (! $profil->quartier) {
            $points[] = Libelle::libelle('point_quartier');
        }

        if (! $profil->adresse_salon) {
            $points[] = Libelle::libelle('point_adresse_salon');
        }

        if (! $profil->telephone_salon) {
            $points[] = Libelle::libelle('point_telephone_salon');
        }

        if (! $profil->bio) {
            $points[] = Libelle::libelle('point_presentation_salon');
        }

        if (! $profil->photo_vitrine) {
            $points[] = Libelle::libelle('point_photo_vitrine');
        }

        if ($nombreServices === 0) {
            $points[] = Libelle::libelle('point_aucune_prestation');
        }

        if (! $prestataire->phone) {
            $points[] = Libelle::libelle('point_telephone_compte');
        }

        if (! $prestataire->email_verified_at) {
            $points[] = Libelle::libelle('point_email_non_verifie');
        }

        return $points;
    }
}
