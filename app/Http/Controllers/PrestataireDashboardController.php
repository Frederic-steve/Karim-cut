<?php

namespace App\Http\Controllers;

use App\Models\Abonnement;
use App\Models\Categorie;
use App\Models\Commande;
use App\Models\Relance;
use App\Models\Service;
use App\Models\ServiceVariant;
use App\Models\User;
use App\Notifications\ReservationStatusNotification;
use App\Support\CurrencyFormatter;
use App\Support\ImageFichier;
use App\Support\Libelle;
use App\Support\PlanLimites;
use App\Support\RevenusProfessionnel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PrestataireDashboardController extends Controller
{
    /**
     * Nombre d'elements affiches par page dans les listes paginees.
     */
    private const PAR_PAGE = 20;

    public function index(): Response
    {
        /** @var User $user */
        $user = Auth::user();

        // Les revenus du professionnel sont mesures canal par canal : un
        // reglement au salon lui laisse la totalite du montant (spec §19).
        $revenus = RevenusProfessionnel::calculer((int) $user->id);

        $upcoming = $user->commandesPrestataire()
            ->with('client')
            ->whereIn('statut', [Commande::STATUT_EN_ATTENTE, Commande::STATUT_CONFIRMEE])
            ->where('date_rendez_vous', '>=', now())
            ->orderBy('date_rendez_vous')
            ->limit(5)
            ->get();

        // Le compteur porte sur l'ensemble des rendez-vous a venir, pas sur
        // la liste tronquee affichee en page.
        $totalUpcoming = $user->commandesPrestataire()
            ->whereIn('statut', [Commande::STATUT_EN_ATTENTE, Commande::STATUT_CONFIRMEE])
            ->where('date_rendez_vous', '>=', now())
            ->count();

        return Inertia::render('Prestataire/Dashboard', [
            'stats' => [
                ['label' => Libelle::libelle('rendez_vous_venir'), 'value' => (string) $totalUpcoming, 'trend' => Libelle::libelle('confirmes_et_en_attente')],
                ['label' => Libelle::libelle('prestations'), 'value' => (string) $user->services()->count(), 'trend' => Libelle::libelle('dans_votre_catalogue')],
                ['label' => Libelle::libelle('demandes_en_attente'), 'value' => (string) $user->commandesPrestataire()->where('statut', 'en_attente')->count(), 'trend' => Libelle::libelle('a_traiter')],
                ['label' => Libelle::libelle('revenus_encaisse'), 'value' => CurrencyFormatter::format($revenus['revenus']), 'trend' => Libelle::libelle('paiements_regles')],
            ],
            'upcoming' => $upcoming->map(fn (Commande $commande) => [
                'id' => $commande->id,
                'client' => $commande->client?->name ?? Libelle::libelle('client_supprime'),
                'service' => $commande->nom_service,
                'heure' => $commande->date_rendez_vous?->format('d/m H:i'),
                'statut' => $commande->statut === 'confirmee' ? Libelle::libelle('confirme') : Libelle::libelle('en_attente'),
            ])->all(),
            // Formule en cours, pour afficher son echeance sur le tableau de bord.
            'abonnement' => $this->abonnementEnCours($user),
            'services' => $user->services()->latest()->limit(5)->get()->map(fn (Service $service) => [
                'nom' => $service->nom_service,
                'prix' => CurrencyFormatter::format($service->prix),
                'type' => $service->type_service === 'domicile' ? Libelle::libelle('a_domicile') : Libelle::libelle('au_salon'),
            ])->all(),
        ]);
    }

    /**
     * Formule active (non echue) du professionnel, ou null.
     *
     * @return array<string, mixed>|null
     */
    private function abonnementEnCours(User $user): ?array
    {
        $abonnement = $user->abonnements()
            ->where('statut', Abonnement::STATUT_ACTIF)
            ->where(fn ($query) => $query->whereNull('fin')->orWhere('fin', '>', now()))
            ->latest('debut')
            ->first();

        if (! $abonnement) {
            return null;
        }

        return [
            'nom' => config("abonnements.plans.{$abonnement->offre}.nom", $abonnement->offre),
            'fin' => $abonnement->fin?->format('d/m/Y'),
            'jours_restants' => $abonnement->fin ? (int) ceil(now()->diffInHours($abonnement->fin) / 24) : null,
        ];
    }

    public function planning(): Response
    {
        /** @var User $user */
        $user = Auth::user();
        $stored = $user->disponibilites()->get()->keyBy('jour_semaine');

        return Inertia::render('Prestataire/Planning', [
            'days' => collect(range(1, 7))->map(fn (int $number) => [
                'numero' => $number,
                'jour' => Libelle::jour($number),
                'ouvert' => (bool) ($stored->get($number)?->ouvert ?? false),
                'heure_debut' => $stored->get($number)?->heure_debut ? substr($stored->get($number)->heure_debut, 0, 5) : '',
                'heure_fin' => $stored->get($number)?->heure_fin ? substr($stored->get($number)->heure_fin, 0, 5) : '',
            ])->values()->all(),
            'agenda' => $this->agenda($user, $stored),
        ]);
    }

    /**
     * Agenda des rendez-vous des sept prochains jours.
     *
     * Seuls les rendez-vous encore actifs (en attente ou confirmes) figurent a
     * l'agenda : une reservation annulee, refusee ou terminee n'occupe plus la
     * journee. Les creneaux affiches sont ceux que le professionnel a declares
     * dans ses disponibilites : aucune plage n'est inventee.
     */
    private function agenda(User $user, Collection $stored): array
    {
        $debut = now()->startOfDay();
        $fin = $debut->copy()->addDays(6)->endOfDay();

        $rendezVous = $user->commandesPrestataire()
            ->with('client')
            ->whereIn('statut', [Commande::STATUT_EN_ATTENTE, Commande::STATUT_CONFIRMEE])
            ->whereBetween('date_rendez_vous', [$debut, $fin])
            ->orderBy('date_rendez_vous')
            ->get()
            ->groupBy(fn (Commande $commande) => $commande->date_rendez_vous?->format('Y-m-d'));

        return collect(range(0, 6))->map(function (int $offset) use ($debut, $stored, $rendezVous) {
            $date = $debut->copy()->addDays($offset);
            $numero = $date->dayOfWeekIso;
            $disponibilite = $stored->get($numero);

            return [
                'date' => $date->format('Y-m-d'),
                'jour' => Libelle::jour($numero),
                'date_libelle' => Libelle::date($date, 'd M Y'),
                'aujourdhui' => $offset === 0,
                'ouvert' => (bool) ($disponibilite?->ouvert ?? false),
                'heure_debut' => $disponibilite?->heure_debut ? substr($disponibilite->heure_debut, 0, 5) : null,
                'heure_fin' => $disponibilite?->heure_fin ? substr($disponibilite->heure_fin, 0, 5) : null,
                'rendez_vous' => $rendezVous->get($date->format('Y-m-d'), collect())
                    ->map(fn (Commande $commande) => [
                        'id' => $commande->id,
                        'heure' => $commande->date_rendez_vous?->format('H:i'),
                        'client' => $commande->client?->name ?? Libelle::libelle('client_supprime'),
                        'service' => $commande->nom_service,
                        'lieu' => $commande->lieu_prestation ?? 'salon',
                        'statut' => $commande->statut,
                        'statut_libelle' => Libelle::statutCommande($commande->statut),
                    ])->values()->all(),
            ];
        })->values()->all();
    }

    public function updatePlanning(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $validator = Validator::make($request->all(), [
            'horaires' => ['required', 'array', 'size:7'],
            'horaires.*.numero' => ['required', 'integer', 'between:1,7', 'distinct'],
            'horaires.*.ouvert' => ['required', 'boolean'],
            'horaires.*.heure_debut' => ['nullable', 'date_format:H:i'],
            'horaires.*.heure_fin' => ['nullable', 'date_format:H:i'],
        ]);

        $validator->after(function ($validator) use ($request): void {
            foreach ($request->input('horaires', []) as $index => $schedule) {
                if (! filter_var($schedule['ouvert'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                    continue;
                }
                if (empty($schedule['heure_debut']) || empty($schedule['heure_fin'])) {
                    $validator->errors()->add("horaires.{$index}.heure_debut", 'Indiquez les heures d’ouverture et de fermeture.');
                } elseif ($schedule['heure_fin'] <= $schedule['heure_debut']) {
                    $validator->errors()->add("horaires.{$index}.heure_fin", 'L’heure de fermeture doit être après l’ouverture.');
                }
            }
        });

        $validated = $validator->validate();
        DB::transaction(function () use ($user, $validated): void {
            foreach ($validated['horaires'] as $schedule) {
                $open = (bool) $schedule['ouvert'];
                $user->disponibilites()->updateOrCreate(
                    ['jour_semaine' => $schedule['numero']],
                    [
                        'ouvert' => $open,
                        'heure_debut' => $open ? $schedule['heure_debut'] : null,
                        'heure_fin' => $open ? $schedule['heure_fin'] : null,
                    ],
                );
            }
        });

        return back()->with(
            'success',
            Libelle::message('horaires_enregistres', [], 'Vos horaires ont été enregistrés.')
        );
    }

    /**
     * Catalogue des prestations, pagine cote serveur.
     *
     * Le paginateur est serialise par Inertia : la page consomme
     * `services.data` et `services.links`.
     */
    public function services(): Response
    {
        /** @var User $user */
        $user = Auth::user();

        $services = $user->services()
            ->with(['category', 'variantes'])
            ->latest()
            ->paginate(self::PAR_PAGE)
            ->withQueryString();

        return Inertia::render('Prestataire/Services', [
            'services' => $services->through(fn (Service $service) => [
                'id' => $service->id,
                'nom' => $service->nom_service,
                'description' => $service->description,
                'image' => ImageFichier::url($service->image),
                'duree' => $service->duree_minutes,
                'prix' => (int) round((float) $service->prix),
                'prix_formate' => CurrencyFormatter::format($service->prix),
                'type' => $service->type_service,
                // Categorie de la prestation (spec §6) et statut actif / inactif.
                'categorie_id' => $service->category_id,
                'categorie' => $service->category?->nom,
                'statut' => $service->statut,
                // Variantes proposees (spec §7).
                'variantes' => $service->variantes
                    ->map(fn (ServiceVariant $variante) => [
                        'id' => $variante->id,
                        'nom' => $variante->nom,
                        'description' => $variante->description,
                        'prix' => (int) round((float) $variante->prix),
                        'prix_formate' => CurrencyFormatter::format($variante->prix),
                        'duree' => $variante->duree_minutes,
                        'actif' => (bool) $variante->actif,
                    ])->all(),
            ]),
            'accepteDomicile' => (bool) $user->prestataireProfile?->accepte_domicile,
            // Categories proposees dans le formulaire : seules les categories
            // actives sont proposables (les autres restent lisibles dans les
            // fiches deja renseignees).
            'categories' => Categorie::query()
                ->where('actif', true)
                ->orderBy('ordre')
                ->orderBy('nom')
                ->get()
                ->map(fn (Categorie $categorie) => [
                    'id' => $categorie->id,
                    'nom' => $categorie->nom,
                ])->all(),
        ]);
    }

    public function storeService(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        // Le quota de prestations depend de l'offre en cours : l'offre
        // gratuite est limitee, les offres payantes sont illimitees.
        if (PlanLimites::quotaPrestationsAtteint($user)) {
            $limite = PlanLimites::prestationsMax($user);

            return back()->withErrors([
                'nom_service' => "Votre offre actuelle autorise au maximum {$limite} prestations. Souscrivez une offre supérieure pour en ajouter davantage.",
            ])->withInput();
        }

        $validated = $this->validateService($request);

        $service = $user->services()->create(Arr::except($validated, ['image', 'supprimer_image']));
        $this->enregistrerIllustration($request, $service, $user->id);

        return back()->with(
            'success',
            Libelle::message('prestation_ajoutee', [], 'La prestation a été ajoutée.')
        );
    }

    public function updateService(Request $request, Service $service): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $service = $user->services()->findOrFail($service->id);

        $validated = $this->validateService($request);
        $service->update(Arr::except($validated, ['image', 'supprimer_image']));
        $this->enregistrerIllustration($request, $service, $user->id);

        return back()->with(
            'success',
            Libelle::message('prestation_mise_a_jour', [], 'La prestation a été mise à jour.')
        );
    }

    public function destroyService(Service $service): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $service = $user->services()->findOrFail($service->id);

        // L'illustration est un fichier sur le disque : elle est supprimee avec
        // la prestation, sinon le stockagePublic accumule les orphelins.
        ImageFichier::supprimer($service->image);
        $service->delete();

        return back()->with(
            'success',
            Libelle::message('prestation_supprimee', [], 'La prestation a été supprimée.')
        );
    }

    /**
     * Enregistre l'illustration d'une prestation.
     *
     * Trois cas :
     * - un fichier est envoye : il remplace l'illustration precedente ;
     * - `supprimer_image` est vrai : l'illustration est retiree ;
     * - aucun fichier et aucun retrait demande : l'illustration est conservee.
     */
    private function enregistrerIllustration(Request $request, Service $service, int $prestataireId): void
    {
        $ancienne = $service->image;

        if ($request->boolean('supprimer_image')) {
            $service->update(['image' => null]);
            ImageFichier::supprimer($ancienne);

            return;
        }

        if (! $request->hasFile('image')) {
            return;
        }

        $fichier = $request->file('image');
        ImageFichier::verifier($fichier, 'image');

        $chemin = $fichier->store(
            'prestataires/'.$prestataireId.'/prestations/'.$service->id,
            'public'
        );

        $service->update(['image' => $chemin]);

        if ($ancienne && $ancienne !== $chemin) {
            ImageFichier::supprimer($ancienne);
        }
    }

    private function validateService(Request $request): array
    {
        $validated = $request->validate([
            'nom_service' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'supprimer_image' => ['nullable', 'boolean'],
            'prix' => ['required', 'integer', 'min:1', 'max:100000000'],
            'duree_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'type_service' => ['required', Rule::in(['salon', 'domicile'])],
            // Categorie de la prestation (spec §6) : taxonomie globale, geree
            // par le Super Admin. Elle reste facultative.
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('actif', true),
            ],
            // Statut actif / inactif (spec §6) : une prestation inactive reste
            // dans le catalogue du professionnel mais n'est plus proposee aux
            // clients.
            'statut' => ['nullable', Rule::in(Service::STATUTS)],
        ]);

        if ($validated['type_service'] === 'domicile' && ! Auth::user()->prestataireProfile?->accepte_domicile) {
            throw ValidationException::withMessages([
                'type_service' => 'Activez d’abord les prestations à domicile dans votre profil.',
            ]);
        }

        // Le statut par defaut est `actif` : une prestation creee sans choix
        // explicite reste proposee aux clients.
        $validated['statut'] = $validated['statut'] ?? Service::STATUT_ACTIF;
        $validated['category_id'] = $validated['category_id'] ?? null;

        return $validated;
    }

    /**
     * Reservations du professionnel, paginees cote serveur.
     *
     * Le paginateur est serialise par Inertia : la page consomme
     * `commandes.data` et `commandes.links`.
     */
    public function commandes(): Response
    {
        /** @var User $user */
        $user = Auth::user();

        $commandes = $user->commandesPrestataire()
            ->with(['client', 'paiement'])
            ->latest()
            ->paginate(self::PAR_PAGE)
            ->withQueryString();

        // Commandes deja relancees aujourd'hui : le professionnel ne peut
        // envoyer qu'un rappel par reservation et par jour.
        $relanceesAujourdhui = Relance::where('prestataire_id', $user->id)
            ->whereDate('created_at', today())
            ->pluck('commande_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return Inertia::render('Prestataire/Commandes', [
            'commandes' => $commandes->through(fn (Commande $commande) => [
                'id' => $commande->id,
                'client' => $commande->client?->name ?? 'Client supprimé',
                'service' => $commande->nom_service,
                'lieu' => $commande->lieu_prestation ?? 'salon',
                'adresse' => $commande->adresse_rendez_vous,
                'date' => $commande->date_rendez_vous?->format('d/m/Y H:i'),
                'montant' => CurrencyFormatter::format($commande->montant_total),
                'statut' => $commande->statut,
                'statut_libelle' => Libelle::statutCommande($commande->statut),
                // Les actions proposees dependent du statut courant : le
                // serveur reste seul juge des transitions autorisees.
                'actions' => $commande->statutsAutorises(),
                'modifiable' => $commande->statut === Commande::STATUT_EN_ATTENTE,
                // Le professionnel peut encaisser le reglement recu au salon :
                // la commande doit etre payable et sans paiement deja pose.
                'payable' => $commande->peutEtrePayee() && $commande->paiement === null,
                'paiement_existe' => $commande->paiement !== null,
                'paiement_statut' => $commande->paiement?->statut,
                // Rappel client : possible sur une reservation encore
                // ouverte, a venir, et non encore relancee aujourd'hui.
                'relanceable' => in_array($commande->statut, [
                    Commande::STATUT_EN_ATTENTE,
                    Commande::STATUT_CONFIRMEE,
                ], true)
                    && $commande->date_rendez_vous?->startOfDay()->gte(today())
                    && ! in_array((int) $commande->id, $relanceesAujourdhui, true),
            ]),
        ]);
    }

    public function updateCommande(Request $request, Commande $commande): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $commande = $user->commandesPrestataire()->findOrFail($commande->id);

        // Seul le professionnel concerne peut statuer sur la demande.
        $this->authorize('update', $commande);

        $validated = $request->validate([
            // Le cycle de vie complet de la reservation est accessible au
            // professionnel : il confirme ou refuse la demande, puis cloture
            // la prestation (terminee / no_show) ou l'annule.
            'statut' => ['required', Rule::in([
                Commande::STATUT_CONFIRMEE,
                Commande::STATUT_REFUSEE,
                Commande::STATUT_ANNULEE,
                Commande::STATUT_TERMINEE,
                Commande::STATUT_NO_SHOW,
            ])],
        ]);

        $statut = $validated['statut'];

        // Une commande deja traitee (ou annulee) ne change plus de statut :
        // la table de transitions du modele fait foi.
        abort_unless($commande->transitionAutorisee($statut), 409);

        $commande->update(['statut' => $statut]);

        // Le client est prévenu de la décision (notification en base, visible
        // dans la cloche de la barre supérieure).
        $commande->client?->notify(new ReservationStatusNotification(
            statut: $statut,
            service: (string) $commande->nom_service,
            date: Libelle::dateHeure($commande->date_rendez_vous),
            url: route('client.commandes'),
        ));

        return back()->with('success', match ($statut) {
            Commande::STATUT_CONFIRMEE => Libelle::message('reservation_confirmee', [], 'La réservation est confirmée.'),
            Commande::STATUT_REFUSEE => Libelle::message('reservation_refusee', [], 'La réservation a été refusée.'),
            Commande::STATUT_ANNULEE => Libelle::message('reservation_statut_annulee', [], 'La réservation a été annulée.'),
            Commande::STATUT_TERMINEE => Libelle::message('prestation_terminee', [], 'La prestation est marquée comme terminée.'),
            Commande::STATUT_NO_SHOW => Libelle::message('absence_enregistree', [], 'La absence du client a été enregistrée.'),
            default => Libelle::message('reservation_mise_a_jour', [], 'La réservation a été mise à jour.'),
        });
    }
}
