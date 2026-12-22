<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use App\Models\Commande;
use App\Models\Employee;
use App\Models\Promotion;
use App\Models\User;
use App\Notifications\ReservationRequestedNotification;
use App\Support\CurrencyFormatter;
use App\Support\Libelle;
use App\Support\NoteAvis;
use App\Support\PrestataireFiche;
use App\Support\PromotionApplicabilite;
use App\Support\ReservationBooking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ClientDashboardController extends Controller
{
    /**
     * Plafond des frais de déplacement (FCFA).
     *
     * Le navigateur ne peut pas gonfler le montant d'une commande au-delà de
     * cette valeur : le total est recalculé par le serveur.
     */
    public const FRAIS_DEPLACEMENT_MAX = 1000000;

    public function index(): Response
    {
        /** @var User $user */
        $user = Auth::user();

        $commandes = Commande::where('client_id', $user->id)
            ->with('prestataire.prestataireProfile')
            ->latest()
            ->take(4)
            ->get();

        // Les statistiques portent sur l'ensemble des reservations du client,
        // pas sur la liste tronquee affichee en page.
        $totalCommandes = Commande::where('client_id', $user->id)->count();
        $totalPrestataires = Commande::where('client_id', $user->id)
            ->distinct()
            ->count('prestataire_id');
        $totalNotifications = $user->notifications()->count();

        $prestataires = User::where('role', 'prestataire')
            ->whereHas('prestataireProfile', fn ($query) => $query->where('statut_validation', 'valide'))
            ->with(['prestataireProfile', 'services'])
            ->latest()
            ->take(6)
            ->get();

        $notes = NoteAvis::parPrestataires($prestataires->pluck('id')->all());

        $notifications = $user->notifications()->latest()->take(3)->get()->map(function ($notification) {
            $data = $notification->data ?? [];
            $params = (array) ($data['params'] ?? []);

            return [
                'id' => $notification->id,
                // Retraduit dans la langue du lecteur, comme dans NotificationFeed.
                'title' => Libelle::notif((string) ($data['title_key'] ?? ''), $params, (string) ($data['title'] ?? 'Notification')),
                'message' => Libelle::notif((string) ($data['message_key'] ?? ''), $params, (string) ($data['message'] ?? '')),
                'type' => $data['type'] ?? 'info',
                'created_at' => Libelle::dateHeure($notification->created_at),
            ];
        })->all();

        return Inertia::render('Client/Dashboard', [
            'stats' => [
                ['label' => Libelle::libelle('reservations'), 'value' => (string) $totalCommandes],
                ['label' => Libelle::libelle('professionnels_rencontres'), 'value' => (string) $totalPrestataires],
                ['label' => Libelle::libelle('notifications'), 'value' => (string) $totalNotifications],
            ],
            'commandes' => $commandes->map(function ($commande) {
                return [
                    'id' => $commande->id,
                    'prestataire' => $commande->prestataire?->prestataireProfile?->nom_salon ?? $commande->prestataire?->name ?? 'Prestataire',
                    'service' => $commande->nom_service ?? 'Service',
                    'date' => Libelle::dateHeure($commande->date_rendez_vous),
                    'statut' => $commande->statut,
                    'statut_libelle' => Libelle::statutCommande($commande->statut),
                    'montant' => CurrencyFormatter::format($commande->montant_total),
                ];
            })->all(),
            'prestataires' => $prestataires->map(function ($prestataire) use ($notes) {
                $note = $notes->get((string) $prestataire->id) ?? ['note' => null, 'nombre' => 0];

                return [
                    'id' => $prestataire->id,
                    'nom' => $prestataire->prestataireProfile?->nom_salon ?? $prestataire->name,
                    'ville' => $prestataire->prestataireProfile?->ville ?? $prestataire->adresse ?? 'Douala',
                    'quartier' => $prestataire->prestataireProfile?->quartier,
                    'type' => Libelle::typeProfessionnel($prestataire->prestataireProfile?->type_professionnel),
                    'photo_vitrine' => $this->photoUrl($prestataire->prestataireProfile?->photo_vitrine),
                    'note' => $note['note'],
                    'nombre_avis' => $note['nombre'],
                    'services' => $prestataire->services->take(3)->map(function ($service) {
                        return ['nom' => $service->nom_service, 'prix' => (float) $service->prix];
                    })->all(),
                ];
            })->all(),
            'notifications' => $notifications,
        ]);
    }

    public function recherche(): Response
    {
        $filters = request()->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'ville' => ['nullable', 'string', 'max:100'],
            'lieu' => ['nullable', Rule::in(['salon', 'domicile'])],
            'prix_max' => ['nullable', 'integer', 'min:0'],
            // Categorie de prestation (spec §6) : la taxonomie globale, geree
            // par le Super Admin.
            'categorie' => ['nullable', 'integer', Rule::exists('categories', 'id')],
        ]);
        $search = trim($filters['q'] ?? '');

        $serviceFilter = function ($query) use ($filters): void {
            // Une prestation inactive reste dans le catalogue du professionnel
            // mais n'est plus proposee aux clients (spec §6).
            $query->where('statut', 'actif');

            if (! empty($filters['lieu'])) {
                $query->where('type_service', $filters['lieu']);
            }
            if (isset($filters['prix_max']) && $filters['prix_max'] !== '') {
                $query->where('prix', '<=', $filters['prix_max']);
            }
            if (! empty($filters['categorie'])) {
                $query->where('category_id', $filters['categorie']);
            }
        };

        $providerQuery = User::query()
            ->where('role', 'prestataire')
            ->whereHas('prestataireProfile', fn ($profile) => $profile->where('statut_validation', 'valide'))
            ->with(['prestataireProfile', 'services' => $serviceFilter, 'services.category'])
            ->whereHas('services', $serviceFilter);

        if ($search !== '') {
            $providerQuery->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('adresse', 'like', "%{$search}%")
                    ->orWhereHas('prestataireProfile', fn ($profile) => $profile
                        ->where('nom_salon', 'like', "%{$search}%")
                        ->orWhere('type_professionnel', 'like', "%{$search}%")
                        ->orWhere('ville', 'like', "%{$search}%")
                        ->orWhere('quartier', 'like', "%{$search}%"))
                    ->orWhereHas('services', fn ($service) => $service
                        ->where('nom_service', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%"));
            });
        }
        if (! empty($filters['ville'])) {
            $location = '%'.trim($filters['ville']).'%';
            $providerQuery->where(function ($query) use ($location): void {
                $query->where('adresse', 'like', $location)
                    ->orWhereHas('prestataireProfile', fn ($profile) => $profile
                        ->where('ville', 'like', $location)
                        ->orWhere('quartier', 'like', $location)
                        ->orWhere('adresse_salon', 'like', $location));
            });
        }

        $prestataires = $providerQuery
            ->latest()
            ->paginate(12)
            ->withQueryString();

        // Les notes affichees dans les resultats proviennent des avis reels.
        $notes = NoteAvis::parPrestataires($prestataires->getCollection()->pluck('id')->all());

        return Inertia::render('Client/Rechercher', [
            'filters' => [
                'q' => $filters['q'] ?? '',
                'ville' => $filters['ville'] ?? '',
                'lieu' => $filters['lieu'] ?? '',
                'prix_max' => $filters['prix_max'] ?? '',
                // Identifiant de categorie : un entier quand un filtre est pose,
                // une chaine vide sinon.
                'categorie' => isset($filters['categorie']) && $filters['categorie'] !== ''
                    ? (int) $filters['categorie']
                    : '',
            ],
            // Categories actives proposees dans le filtre : la liste vient de la
            // taxonomie globale, aucune categorie n'est inventee.
            'categories' => Categorie::query()
                ->where('actif', true)
                ->orderBy('ordre')
                ->orderBy('nom')
                ->get()
                ->map(fn (Categorie $categorie) => [
                    'id' => $categorie->id,
                    'nom' => $categorie->nom,
                ])->all(),
            'prestataires' => $prestataires->through(function ($prestataire) use ($notes) {
                $note = $notes->get((string) $prestataire->id) ?? ['note' => null, 'nombre' => 0];

                return [
                    'id' => $prestataire->id,
                    'nom' => $prestataire->prestataireProfile?->nom_salon ?? $prestataire->name,
                    'ville' => $prestataire->prestataireProfile?->ville ?? $prestataire->adresse ?? 'Douala',
                    'quartier' => $prestataire->prestataireProfile?->quartier,
                    'bio' => $prestataire->prestataireProfile?->bio ?? 'Professionnel certifié pour la beauté et le style.',
                    'type_professionnel' => $prestataire->prestataireProfile?->type_professionnel,
                    'photo_vitrine' => $this->photoUrl($prestataire->prestataireProfile?->photo_vitrine),
                    'note' => $note['note'],
                    'nombre_avis' => $note['nombre'],
                    'services' => $prestataire->services->map(fn ($service) => [
                        'id' => $service->id,
                        'nom' => $service->nom_service,
                        'prix' => (float) $service->prix,
                        'lieu' => $service->type_service,
                        'categorie' => $service->category?->nom,
                    ])->all(),
                ];
            }),
        ]);
    }

    public function showPrestataire(User $prestataire): Response
    {
        if ($prestataire->role !== 'prestataire' || $prestataire->prestataireProfile?->statut_validation !== 'valide') {
            abort(404);
        }

        return Inertia::render('Client/PrestataireProfil', [
            'prestataire' => PrestataireFiche::payload($prestataire),
            // Le bouton « favori » doit refléter l'état reel : un visiteur
            // non connecte n'a pas de favoris.
            'est_favori' => $this->estFavori($prestataire),
        ]);
    }

    /**
     * Le professionnel est-il dans les favoris du visiteur connecte ?
     */
    private function estFavori(User $prestataire): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        return $user->favoris()->where('prestataire_id', $prestataire->id)->exists();
    }

    public function createReservation(User $prestataire): Response
    {
        if ($prestataire->role !== 'prestataire' || $prestataire->prestataireProfile?->statut_validation !== 'valide') {
            abort(404);
        }

        /** @var User $client */
        $client = Auth::user();

        return Inertia::render('Client/Reservation', [
            'prestataire' => [
                'id' => $prestataire->id,
                'nom' => $prestataire->prestataireProfile?->nom_salon ?? $prestataire->name,
                'ville' => $prestataire->prestataireProfile?->ville ?? $prestataire->adresse ?? 'Douala',
                'quartier' => $prestataire->prestataireProfile?->quartier,
                'accepte_domicile' => (bool) $prestataire->prestataireProfile?->accepte_domicile,
            ],
            // Seules les prestations actives sont proposables a la reservation
            // (spec §6) ; leurs variantes actives sont listees avec leur
            // propre prix et leur propre duree (spec §7).
            'services' => $prestataire->services()
                ->where('statut', 'actif')
                ->with(['category', 'variantes' => fn ($query) => $query->where('actif', true)])
                ->get()
                ->map(function ($service) {
                    return [
                        'id' => $service->id,
                        'nom' => $service->nom_service,
                        'prix' => (float) $service->prix,
                        'duree' => $service->duree_minutes,
                        'type' => $service->type_service,
                        'categorie' => $service->category?->nom,
                        'variantes' => $service->variantes->map(fn ($variante) => [
                            'id' => $variante->id,
                            'nom' => $variante->nom,
                            'description' => $variante->description,
                            'prix' => (float) $variante->prix,
                            'duree' => $variante->duree_minutes,
                        ])->all(),
                    ];
                })->all(),
            // Employes du salon (spec §8) : le client choisit le collaborateur
            // qui realisera la prestation (spec §13). Seuls les employes actifs
            // sont proposes.
            'employes' => $prestataire->employes()
                ->where('statut', 'actif')
                ->with('services:id')
                ->get()
                ->map(function (Employee $employe) {
                    return [
                        'id' => $employe->id,
                        'nom' => $employe->nom,
                        'poste' => $employe->poste,
                        'photo' => $employe->photo,
                        // Un employe sans restriction declaree peut realiser
                        // toutes les prestations du salon.
                        'services' => $employe->services->pluck('id')->all(),
                        'toutes_prestations' => $employe->services->isEmpty(),
                    ];
                })->all(),
            // Promotions du salon (spec §26) : la liste est recalculee par le
            // serveur a chaque changement de prestation ou de date (voir
            // `ClientDashboardController::promotionsDisponibles`), la remise
            // annoncee ici ne vaut que pour la prestation selectionnee.
            'promotions' => $this->promotionsPour($prestataire, $client),
        ]);
    }

    /**
     * Promotions du salon, evaluees pour la prestation et la date choisies.
     *
     * Les regles sont celles de la reservation (voir
     * `App\Support\PromotionApplicabilite`) : le client ne voit que les
     * promotions reellement applicables, et la remise annoncee est celle que
     * le serveur recalculera.
     *
     * Une promotion saisie par son code est ajoutee a la liste : le code
     * donne acces a une promotion que le client ne parcourt pas
     * habituellement.
     *
     * @return list<array<string, mixed>>
     */
    private function promotionsPour(
        User $prestataire,
        User $client,
        ?int $serviceId = null,
        ?string $dateRendezVous = null,
        ?string $code = null,
    ): array {
        $service = null;
        $montant = 0;

        if (! blank($serviceId)) {
            $service = $prestataire->services()->find($serviceId);

            if ($service === null) {
                abort(404);
            }

            $montant = (int) round((float) $service->prix);
        }

        $date = blank($dateRendezVous)
            ? Carbon::today()
            : Carbon::parse($dateRendezVous)->startOfDay();

        $promotions = PromotionApplicabilite::candidats($prestataire, $client, $service, $date, $montant);

        // Promotion saisie par son code : elle est ajoutee si elle n'est pas
        // deja listee.
        $code = trim((string) ($code ?? ''));

        if ($code !== '') {
            $parCode = Promotion::query()
                ->where('prestataire_id', $prestataire->id)
                ->whereRaw('UPPER(code) = ?', [mb_strtoupper($code)])
                ->first();

            if ($parCode !== null && ! collect($promotions)->contains(fn (array $promotion) => $promotion['id'] === (int) $parCode->id)) {
                $evaluation = $service === null
                    ? PromotionApplicabilite::evaluerSansService($parCode, $client, $prestataire, $date)
                    : PromotionApplicabilite::evaluer($parCode, $client, $prestataire, $service, $date, $montant);

                $promotions[] = [
                    'id' => (int) $parCode->id,
                    'code' => $parCode->code,
                    'titre' => $parCode->titre,
                    'description' => $parCode->description,
                    'type' => $parCode->type,
                    'applicable' => $evaluation['applicable'],
                    'remise' => $evaluation['remise'],
                    'raison' => $evaluation['raison'],
                ];
            }
        }

        return array_map(fn (array $promotion) => [
            'id' => $promotion['id'],
            'code' => $promotion['code'],
            'titre' => $promotion['titre'],
            'description' => $promotion['description'],
            'type' => $promotion['type'],
            'applicable' => $promotion['applicable'],
            'remise' => $promotion['remise'],
            'raison' => $promotion['raison'],
        ], $promotions);
    }

    /**
     * Point d'entree JSON du formulaire de reservation : la liste des
     * promotions est recalculee a chaque changement de prestation ou de date.
     */
    public function promotionsDisponibles(Request $request, User $prestataire): JsonResponse
    {
        if ($prestataire->role !== 'prestataire' || $prestataire->prestataireProfile?->statut_validation !== 'valide') {
            abort(404);
        }

        /** @var User $client */
        $client = Auth::user();

        $validated = $request->validate([
            'service_id' => ['nullable', 'integer'],
            'date_rendez_vous' => ['nullable', 'date'],
            'code' => ['nullable', 'string', 'max:40'],
        ]);

        return response()->json([
            'promotions' => $this->promotionsPour(
                $prestataire,
                $client,
                $validated['service_id'] ?? null,
                $validated['date_rendez_vous'] ?? null,
                $validated['code'] ?? null,
            ),
        ]);
    }

    public function storeReservation(Request $request, User $prestataire): RedirectResponse
    {
        if ($prestataire->role !== 'prestataire' || $prestataire->prestataireProfile?->statut_validation !== 'valide') {
            abort(404);
        }

        $validated = $request->validate([
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('prestataire_id', $prestataire->id)],
            'date_rendez_vous' => 'required|date|after_or_equal:today',
            // Plafond sur les frais de déplacement : le montant total ne peut
            // pas être gonflé par le navigateur.
            'frais_deplacement' => ['nullable', 'integer', 'min:0', 'max:'.self::FRAIS_DEPLACEMENT_MAX],
            'adresse_rendez_vous' => 'nullable|string|max:500',
            // Variante retenue (spec §7) : elle doit apartenir a la prestation
            // choisie et etre active. Le prix et la duree sont recalcules par
            // le serveur.
            'service_variant_id' => ['nullable', 'integer'],
            // Employe choisi dans le formulaire (spec §13) : il doit appartenir
            // au salon et etre actif. Le controle est refait apres validation
            // pour verifier l'autorisation sur la prestation.
            'employee_id' => [
                'nullable',
                'integer',
                Rule::exists('employees', 'id')->where(function ($query) use ($prestataire) {
                    $query->where('prestataire_id', $prestataire->id)
                        ->where('statut', 'actif');
                }),
            ],
            // Promotion appliquee (spec §26) : le client choisit soit une
            // promotion de la liste, soit un code. Le serveur la retrouve chez
            // ce professionnel et recalcule la remise (spec §31).
            'promotion_id' => ['nullable', 'integer'],
            'promotion_code' => ['nullable', 'string', 'max:40'],
        ]);

        $service = $prestataire->services()->findOrFail($validated['service_id']);

        // Une prestation inactive n'est plus proposable aux clients.
        if (! $service->estActive()) {
            return back()
                ->withErrors(['service_id' => 'Cette prestation n’est plus disponible.'])
                ->withInput();
        }

        if ($service->type_service === 'domicile' && blank($validated['adresse_rendez_vous'] ?? null)) {
            return back()->withErrors(['adresse_rendez_vous' => 'Indiquez l’adresse du rendez-vous à domicile.'])->withInput();
        }
        if ($service->type_service === 'domicile' && ! $prestataire->prestataireProfile?->accepte_domicile) {
            return back()
                ->withErrors(['service_id' => 'Ce professionnel ne propose pas de rendez-vous à domicile.'])
                ->withInput();
        }

        // L'employe choisi doit etre autorise a realiser la prestation.
        $employe = null;
        if (! blank($validated['employee_id'] ?? null)) {
            $employe = $prestataire->employes()->where('statut', 'actif')->find($validated['employee_id']);

            if (! $employe || ! $employe->estAutorisePour($service)) {
                return back()
                    ->withErrors(['employee_id' => 'Cet employé n’est pas autorisé à réaliser cette prestation.'])
                    ->withInput();
            }
        }

        // Reservation : planning, creneau, montant et commission sont valides
        // par le serveur (voir App\Support\ReservationBooking).
        $commande = ReservationBooking::reserver(
            client: Auth::user(),
            prestataire: $prestataire,
            service: $service,
            dateRendezVous: (string) $validated['date_rendez_vous'],
            options: [
                'frais_deplacement' => (int) ($validated['frais_deplacement'] ?? 0),
                'adresse_rendez_vous' => $service->type_service === 'domicile'
                    ? $validated['adresse_rendez_vous']
                    : null,
                'employee_id' => $employe?->id,
                // Variante retenue (spec §7) : prix et duree recalcules par le
                // serveur a partir de la variante.
                'service_variant_id' => $validated['service_variant_id'] ?? null,
                // Promotion demandee (spec §26) : le serveur verifie son
                // appartenance au salon et recalcule la remise.
                'promotion_id' => $validated['promotion_id'] ?? null,
                'promotion_code' => $validated['promotion_code'] ?? null,
            ],
        );

        // Le professionnel est prévenu de la demande (notification en base,
        // visible dans la cloche de la barre supérieure).
        $prestataire->notify(new ReservationRequestedNotification(
            clientName: Auth::user()?->name ?? 'Un client',
            service: (string) $service->nom_service,
            date: Libelle::dateHeure($commande->date_rendez_vous),
            url: route('prestataire.commandes'),
        ));

        return redirect()->route('client.commandes')->with(
            'success',
            Libelle::message('reservation_enregistree', [], 'Votre réservation a bien été enregistrée.')
        );
    }

    /**
     * Annule une reservation.
     *
     * Le client peut annuler tant que la prestation n'a pas eu lieu.
     */
    public function cancelReservation(Commande $commande): RedirectResponse
    {
        $this->authorize('cancel', $commande);

        if (! $commande->transitionAutorisee(Commande::STATUT_ANNULEE)) {
            return back()->with(
                'error',
                Libelle::message('reservation_annulation_impossible', [], 'Cette réservation ne peut plus être annulée.')
            );
        }

        $commande->update(['statut' => Commande::STATUT_ANNULEE]);

        return back()->with(
            'success',
            Libelle::message('reservation_annulee', [], 'Votre réservation a bien été annulée.')
        );
    }

    /**
     * Reprogramme une reservation.
     *
     * Meme controle de planning et de creneau qu'a la reservation initiale.
     */
    public function rescheduleReservation(Request $request, Commande $commande): RedirectResponse
    {
        $this->authorize('reschedule', $commande);

        $validated = $request->validate([
            'date_rendez_vous' => ['required', 'date', 'after_or_equal:today'],
        ]);

        ReservationBooking::reprogrammer($commande, (string) $validated['date_rendez_vous']);

        return back()->with(
            'success',
            Libelle::message('reservation_reprogrammee', [], 'Votre réservation a bien été reprogrammée.')
        );
    }

    public function commandes(): Response
    {
        $commandes = Commande::where('client_id', Auth::id())
            ->with(['prestataire.prestataireProfile', 'paiement'])
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(function (Commande $commande) {
                $annulable = in_array($commande->statut, [
                    Commande::STATUT_EN_ATTENTE,
                    Commande::STATUT_CONFIRMEE,
                ], true);

                return [
                    'id' => $commande->id,
                    'prestataire' => $commande->prestataire?->prestataireProfile?->nom_salon ?? $commande->prestataire?->name ?? 'Prestataire',
                    'service' => $commande->nom_service ?? 'Service',
                    'date' => Libelle::dateHeure($commande->date_rendez_vous),
                    'date_iso' => $commande->date_rendez_vous?->format('Y-m-d'),
                    'statut' => $commande->statut,
                    'statut_libelle' => Libelle::statutCommande($commande->statut),
                    'montant' => CurrencyFormatter::format($commande->montant_total),
                    // Le client peut annuler ou reprogrammer tant que la
                    // prestation n'a pas eu lieu.
                    'annulable' => $annulable,
                    'reprogrammable' => $annulable,
                    // Une commande est reglable tant qu'elle est payable et
                    // qu'aucun paiement n'y est encore rattache.
                    'payable' => $commande->peutEtrePayee() && $commande->paiement === null,
                    'paiement_existe' => $commande->paiement !== null,
                    'paiement_statut' => $commande->paiement?->statut,
                ];
            });

        return Inertia::render('Client/Commandes', [
            'commandes' => $commandes,
        ]);
    }

    private function photoUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return Str::startsWith($path, ['http://', 'https://'])
            ? $path
            : asset('storage/'.ltrim($path, '/'));
    }
}
