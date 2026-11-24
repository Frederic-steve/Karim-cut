<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Employee;
use App\Models\User;
use App\Notifications\ReservationStatusNotification;
use App\Support\CurrencyFormatter;
use App\Support\Libelle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Espace employe : agenda et reservations confiees (spec §8 et §18).
 *
 * L'employe consulte les rendez-vous qui lui sont confies et met a jour leur
 * statut (confirmation sur place, cloture, absence). Il ne gere ni le
 * catalogue du salon, ni les employes, ni les finances : ces espaces restent
 * reserves au professionnel.
 */
class EmployeDashboardController extends Controller
{
    /**
     * Statuts qu'un employe peut himself poser sur une reservation.
     *
     * Le refus et l'annulation restent des decisions du professionnel (et de
     * l'annulation par le client).
     *
     * @var list<string>
     */
    public const STATUTS_EMPLOYE = [
        Commande::STATUT_CONFIRMEE,
        Commande::STATUT_TERMINEE,
        Commande::STATUT_NO_SHOW,
    ];

    /**
     * Nombre d'elements affiches par page dans la liste paginee.
     */
    private const PAR_PAGE = 20;

    public function index(): Response|RedirectResponse
    {
        $employe = $this->ficheEmploye();

        if (! $employe) {
            return $this->renvoiSansFiche();
        }

        $commandes = $employe->commandes()
            ->with('client')
            ->whereIn('statut', [
                Commande::STATUT_EN_ATTENTE,
                Commande::STATUT_CONFIRMEE,
            ])
            ->orderBy('date_rendez_vous')
            ->get();

        $aujourdhui = Carbon::today();
        $finSemaine = $aujourdhui->copy()->addDays(7);

        return Inertia::render('Employe/Dashboard', [
            'employe' => [
                'nom' => $employe->nom,
                'poste' => $employe->poste,
                'photo' => $employe->photo,
                'salon' => $employe->prestataire?->prestataireProfile?->nom_salon
                    ?? $employe->prestataire?->name,
                'salon_id' => $employe->prestataire_id,
            ],
            'stats' => [
                'aujourdhui' => $commandes->filter(
                    fn (Commande $commande) => $commande->date_rendez_vous?->isSameDay($aujourdhui)
                )->count(),
                'semaine' => $commandes->filter(
                    fn (Commande $commande) => $commande->date_rendez_vous?->betweenIncluded($aujourdhui, $finSemaine)
                )->count(),
                'en_attente' => $commandes->where('statut', Commande::STATUT_EN_ATTENTE)->count(),
            ],
            'rendez_vous' => $commandes->map(fn (Commande $commande) => $this->resume($commande))->all(),
            'termines' => $employe->commandes()
                ->with('client')
                ->whereIn('statut', [
                    Commande::STATUT_TERMINEE,
                    Commande::STATUT_NO_SHOW,
                ])
                ->orderByDesc('date_rendez_vous')
                ->limit(10)
                ->get()
                ->map(fn (Commande $commande) => $this->resume($commande))
                ->all(),
        ]);
    }

    public function commandes(): Response|RedirectResponse
    {
        $employe = $this->ficheEmploye();

        if (! $employe) {
            return $this->renvoiSansFiche();
        }

        $commandes = $employe->commandes()
            ->with('client')
            ->orderByDesc('date_rendez_vous')
            ->paginate(self::PAR_PAGE)
            ->withQueryString();

        return Inertia::render('Employe/Commandes', [
            'employe' => [
                'nom' => $employe->nom,
                'poste' => $employe->poste,
            ],
            'commandes' => $commandes->through(fn (Commande $commande) => $this->resume($commande)),
        ]);
    }

    /**
     * Met a jour le statut d'une reservation confiee a l'employe.
     */
    public function updateCommande(Request $request, Commande $commande): Response|RedirectResponse
    {
        $employe = $this->ficheEmploye();

        if (! $employe) {
            return $this->renvoiSansFiche();
        }

        // La reservation doit bien etre confiee a cet employe.
        abort_unless($commande->employee_id === $employe->id, 403);

        $validated = $request->validate([
            'statut' => ['required', Rule::in(self::STATUTS_EMPLOYE)],
        ]);

        $statut = $validated['statut'];

        // Le serveur reste seul juge des transitions autorisees.
        abort_unless($commande->transitionAutorisee($statut), 409);

        $commande->update(['statut' => $statut]);

        // Le client est prévenu de la decision (notification en base).
        $commande->client?->notify(new ReservationStatusNotification(
            statut: $statut,
            service: (string) $commande->nom_service,
            date: Libelle::dateHeure($commande->date_rendez_vous),
            url: route('client.commandes'),
        ));

        return back()->with('success', match ($statut) {
            Commande::STATUT_CONFIRMEE => Libelle::message('reservation_confirmee', [], 'La réservation est confirmée.'),
            Commande::STATUT_TERMINEE => Libelle::message('prestation_terminee', [], 'La prestation est marquée comme terminée.'),
            Commande::STATUT_NO_SHOW => Libelle::message('reservation_absence', [], 'La réservation est marquée comme absence.'),
            default => Libelle::message('reservation_mise_a_jour', [], 'La réservation a été mise à jour.'),
        });
    }

    /**
     * Fiche employe liee au compte connecte.
     */
    private function ficheEmploye(): ?Employee
    {
        /** @var User $user */
        $user = Auth::user();

        return $user?->ficheEmploye;
    }

    /**
     * Renvoi d'un compte employe sans fiche.
     *
     * Un compte employe sans fiche ne peut rien faire : le renvoi vers le
     * profil permet de signaler l'anomalie sans boucle.
     */
    private function renvoiSansFiche(): RedirectResponse
    {
        return redirect()->route('profile.edit')->with(
            'error',
            Libelle::message(
                'employe_sans_fiche',
                [],
                'Votre compte n’est rattaché à aucune fiche d’employé. Contactez le salon.'
            )
        );
    }

    /**
     * Resume d'une reservation pour l'affichage.
     *
     * @return array<string, mixed>
     */
    private function resume(Commande $commande): array
    {
        return [
            'id' => $commande->id,
            'client' => $commande->client?->name ?? Libelle::libelle('client_supprime'),
            'client_telephone' => $commande->client?->phone,
            'service' => $commande->nom_service,
            'lieu' => $commande->lieu_prestation ?? 'salon',
            'adresse' => $commande->adresse_rendez_vous,
            'date' => $commande->date_rendez_vous?->format('d/m/Y'),
            'heure' => $commande->date_rendez_vous?->format('H:i'),
            'date_heure' => Libelle::dateHeure($commande->date_rendez_vous),
            'montant' => CurrencyFormatter::format($commande->montant_total),
            'statut' => $commande->statut,
            'statut_libelle' => Libelle::statutCommande($commande->statut),
            'actions' => array_values(array_intersect($commande->statutsAutorises(), self::STATUTS_EMPLOYE)),
        ];
    }
}
