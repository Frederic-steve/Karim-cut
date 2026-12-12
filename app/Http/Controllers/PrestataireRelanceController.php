<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Relance;
use App\Models\User;
use App\Notifications\RappelRendezVousNotification;
use App\Support\CurrencyFormatter;
use App\Support\Libelle;
use App\Support\Notificateur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Relances de rendez-vous (spec §16 « rappel », §38).
 *
 * Le professionnel rappelle ses clients : la plateforme compose le message
 * (date, prestation, prix, salon) et l'archive. Le professionnel peut
 * completer le texte, mais il ne peut pas choisir le rendez-vous ni son
 * montant : ces valeurs viennent de la reservation.
 *
 * Deux garde-fous protègent le client :
 *
 *  - un seul rappel par commande et par jour ;
 *  - seules les reservations encore ouvertes et a venir sont relançables.
 */
class PrestataireRelanceController extends Controller
{
    /**
     * Statuts d'une commande encore relançable.
     *
     * Une commande terminee, refusee, annulee ou non honoree n'a plus rien a
     * rappeler : le rendez-vous a deja eu lieu (ou n'aura jamais lieu).
     *
     * @var list<string>
     */
    private const STATUTS_RELANCABLES = [
        Commande::STATUT_EN_ATTENTE,
        Commande::STATUT_CONFIRMEE,
    ];

    /**
     * Longueur maximale du message libre ajoute par le professionnel.
     */
    private const MESSAGE_MAX = 300;

    /**
     * Nombre de relances conservees dans l'historique affiche.
     */
    private const HISTORIQUE_MAX = 20;

    public function index(): Response
    {
        /** @var User $user */
        $user = Auth::user();

        $commandes = $user->commandesPrestataire()
            ->with('client')
            ->whereIn('statut', self::STATUTS_RELANCABLES)
            ->whereDate('date_rendez_vous', '>=', today())
            ->orderBy('date_rendez_vous')
            ->get();

        // Commandes déjà relancées aujourd'hui : le professionnel ne peut
        // envoyer qu'un rappel par reservation et par jour.
        $relanceesAujourdhui = Relance::where('prestataire_id', $user->id)
            ->whereDate('created_at', today())
            ->pluck('commande_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        // Dernier rappel de chaque reservation : l'historique du professionnel
        // est complet, meme quand le rappel date de plusieurs jours.
        $dernieres = Relance::where('prestataire_id', $user->id)
            ->whereIn('commande_id', $commandes->pluck('id')->all())
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('commande_id')
            ->map(fn ($groupe) => $groupe->first());

        $relances = Relance::where('prestataire_id', $user->id)
            ->with('client')
            ->orderByDesc('created_at')
            ->limit(self::HISTORIQUE_MAX)
            ->get()
            ->map(fn (Relance $relance) => [
                'id' => $relance->id,
                'client' => $relance->client?->name ?? 'Client',
                'commande_id' => $relance->commande_id,
                'date_rendez_vous' => Libelle::date($relance->date_rendez_vous),
                'envoye_le' => Libelle::dateHeure($relance->created_at),
                'message' => $relance->message,
            ])->all();

        return Inertia::render('Prestataire/Relances', [
            'commandes' => $commandes->map(fn (Commande $commande) => [
                'id' => $commande->id,
                'client' => $commande->client?->name ?? 'Client',
                'service' => $commande->nom_service ?? 'Prestation',
                'date' => Libelle::dateHeure($commande->date_rendez_vous),
                'montant' => CurrencyFormatter::format($commande->montant_total),
                'statut' => $commande->statut,
                'statut_libelle' => Libelle::statutCommande($commande->statut),
                // Le bouton « Relancer » reste disponible tant qu'aucun
                // rappel n'a ete envoye aujourd'hui pour cette commande.
                'relance_possible' => ! in_array((int) $commande->id, $relanceesAujourdhui, true),
                'derniere_relance' => $dernieres->get($commande->id)
                    ? Libelle::dateHeure($dernieres->get($commande->id)->created_at)
                    : null,
            ])->all(),
            'relances' => $relances,
        ]);
    }

    /**
     * Envoie un rappel au client d'une reservation.
     */
    public function store(Request $request, Commande $commande): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        // Seul le professionnel concerne peut relancer sa reservation.
        $commande = $user->commandesPrestataire()->findOrFail($commande->id);

        $validated = $request->validate([
            // Message libre du professionnel : il complete le rappel, il ne
            // le remplace pas. La longueur est bornee par le serveur.
            'message' => ['nullable', 'string', 'max:'.self::MESSAGE_MAX],
        ]);

        // Seule une reservation encore ouverte peut etre relancee.
        abort_unless(in_array($commande->statut, self::STATUTS_RELANCABLES, true), 409);

        // Le rendez-vous doit etre a venir : un rappel sur une prestation
        // deja honoree n'a pas de sens.
        abort_unless($commande->date_rendez_vous?->startOfDay()->gte(today()), 409);

        // Un seul rappel par commande et par jour.
        abort_if(
            Relance::where('commande_id', $commande->id)->whereDate('created_at', today())->exists(),
            409
        );

        $client = $commande->client;
        abort_unless($client !== null, 409);

        $precision = trim((string) ($validated['message'] ?? ''));

        $params = [
            'prenom' => $this->prenom($client),
            'date' => Libelle::dateHeure($commande->date_rendez_vous),
            'salon' => $commande->prestataire?->prestataireProfile?->nom_salon
                ?? $commande->prestataire?->name
                ?? 'KARIM CUT',
            'prestation' => $commande->nom_service ?? 'Prestation',
            'prix' => CurrencyFormatter::format($commande->montant_total),
            // Le message libre est donne tel quel : une donnee saisie par un
            // utilisateur n'est jamais traduite.
            'precision' => $precision !== '' ? ' '.$precision : '',
        ];

        // Le message envoye est celui qui sera archive : la plateforme reste
        // la seule source du texte.
        $message = trim(Libelle::notifFr(
            'message.rappel_rendez_vous',
            $params,
            'Bonjour '.$params['prenom'].' 👋 Petit rappel : vous avez un rendez-vous le '
                .$params['date'].' chez '.$params['salon'].'. Prestation : '
                .$params['prestation'].' — Prix : '.$params['prix'].'.'
        ));

        DB::transaction(function () use ($commande, $client, $user, $params, $message): void {
            Relance::create([
                'commande_id' => $commande->id,
                'prestataire_id' => $user->id,
                'client_id' => $client->id,
                'date_rendez_vous' => $commande->date_rendez_vous,
                'message' => $message,
            ]);

            Notificateur::envoyer($client, new RappelRendezVousNotification(
                prenom: $params['prenom'],
                date: $params['date'],
                salon: $params['salon'],
                prestation: $params['prestation'],
                prix: $params['prix'],
                url: route('client.commandes'),
                precision: $params['precision'],
            ));
        });

        return back()->with(
            'success',
            Libelle::message(
                'relance_envoyee',
                ['client' => $client->name],
                'Le rappel a été envoyé au client.'
            )
        );
    }

    /**
     * Prenom du client, utilise pour la formule d'ouverture du rappel.
     */
    private function prenom(User $client): string
    {
        return Str::before((string) $client->name, ' ');
    }
}
