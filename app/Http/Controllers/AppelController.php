<?php

namespace App\Http\Controllers;

use App\Models\Appel;
use App\Models\Commande;
use App\Models\Message;
use App\Models\User;
use App\Notifications\AppelManqueNotification;
use App\Support\Messagerie\Diffusion;
use App\Support\Messagerie\Messagerie;
use App\Support\Notificateur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Appels audio WebRTC.
 *
 * Le son passe directement entre les deux navigateurs (ou Android) ; Laravel
 * authentifie, autorise, garde l'etat de l'appel et relaie la signalisation
 * (offre, reponse, candidats ICE) sur le canal prive de l'interlocuteur.
 */
class AppelController extends Controller
{
    /** Serveurs STUN/TURN a donner a RTCPeerConnection. */
    public function configuration(): JsonResponse
    {
        $serveurs = [];
        $stun = config('messagerie.appels.stun', []);

        if ($stun !== []) {
            $serveurs[] = ['urls' => $stun];
        }

        $turn = config('messagerie.appels.turn');

        if (! empty($turn['urls'])) {
            $serveurs[] = array_filter([
                'urls' => $turn['urls'],
                'username' => $turn['username'],
                'credential' => $turn['credential'],
            ]);
        }

        return response()->json([
            'ice_servers' => $serveurs,
            'sonnerie_secondes' => (int) config('messagerie.appels.sonnerie_secondes', 45),
        ]);
    }

    public function demarrer(Request $request, Commande $commande): JsonResponse
    {
        $this->authorize('view', [Message::class, $commande]);
        $user = $request->user();
        $appele = $user->id === $commande->client_id ? $commande->prestataire : $commande->client;
        abort_unless($appele instanceof User, 404);

        self::nettoyer();

        $appel = DB::transaction(function () use ($commande, $user, $appele) {
            $occupe = Appel::query()
                ->whereIn('statut', Appel::ACTIFS)
                ->where(fn ($q) => $q->whereIn('appelant_id', [$user->id, $appele->id])->orWhereIn('appele_id', [$user->id, $appele->id]))
                ->lockForUpdate()
                ->exists();

            if ($occupe) {
                return null;
            }

            return Appel::create([
                'commande_id' => $commande->id,
                'appelant_id' => $user->id,
                'appele_id' => $appele->id,
                'statut' => Appel::SONNE,
            ]);
        });

        if (! $appel) {
            return response()->json(['message' => __('ui.messagerie.appels.occupe')], 409);
        }

        Diffusion::utilisateur($appele->id, 'appel.entrant', ['appel' => self::formater($appel, $appele)]);

        return response()->json(['appel' => self::formater($appel, $user)], 201);
    }

    public function accepter(Request $request, Appel $appel): JsonResponse
    {
        $user = $request->user();
        abort_unless($appel->appele_id === $user->id, 403);

        if ($appel->statut !== Appel::SONNE) {
            return response()->json(['message' => __('ui.messagerie.appels.plus_disponible'), 'appel' => self::formater($appel, $user)], 409);
        }

        $appel->update(['statut' => Appel::EN_COURS, 'decroche_le' => now()]);

        Diffusion::utilisateur($appel->appelant_id, 'appel.accepte', ['appel' => self::formater($appel, $appel->appelant)]);
        // Les autres onglets ou appareils de l'appele cessent de sonner.
        Diffusion::utilisateur($appel->appele_id, 'appel.accepte', ['appel' => self::formater($appel, $appel->appele)]);

        return response()->json(['appel' => self::formater($appel, $user)]);
    }

    public function refuser(Request $request, Appel $appel): JsonResponse
    {
        $user = $request->user();
        abort_unless($appel->appele_id === $user->id, 403);

        if ($appel->statut === Appel::SONNE) {
            $appel->terminer(Appel::REFUSE);
            Diffusion::utilisateur($appel->appelant_id, 'appel.termine', ['appel' => self::formater($appel, $appel->appelant)]);
        }

        return response()->json(['appel' => self::formater($appel->fresh(), $user)]);
    }

    public function raccrocher(Request $request, Appel $appel): JsonResponse
    {
        $user = $request->user();
        abort_unless($appel->participe($user), 403);

        if (in_array($appel->statut, Appel::ACTIFS, true)) {
            // Raccrocher avant que l'autre ait decroche : appel manque pour lui.
            $statut = $appel->statut === Appel::SONNE
                ? ($user->id === $appel->appelant_id ? Appel::MANQUE : Appel::REFUSE)
                : Appel::TERMINE;

            $appel->terminer($statut);

            if ($statut === Appel::MANQUE) {
                self::signalerManque($appel);
            }

            $autre = $appel->interlocuteurDe($user);

            if ($autre) {
                Diffusion::utilisateur($autre->id, 'appel.termine', ['appel' => self::formater($appel, $autre)]);
            }
        }

        return response()->json(['appel' => self::formater($appel->fresh(), $user)]);
    }

    /**
     * Relais de signalisation WebRTC vers l'interlocuteur.
     */
    public function signal(Request $request, Appel $appel): JsonResponse
    {
        $user = $request->user();
        abort_unless($appel->participe($user), 403);

        if (! in_array($appel->statut, Appel::ACTIFS, true)) {
            return response()->json(['message' => __('ui.messagerie.appels.termine')], 409);
        }

        $validated = $request->validate([
            'type' => ['required', Rule::in(['offre', 'reponse', 'candidat'])],
            'donnees' => ['required', 'array'],
            'donnees.sdp' => ['nullable', 'string', 'max:20000'],
            'donnees.type' => ['nullable', 'string', 'max:20'],
            'donnees.candidate' => ['nullable', 'string', 'max:2000'],
            'donnees.sdpMid' => ['nullable', 'string', 'max:64'],
            'donnees.sdpMLineIndex' => ['nullable', 'integer', 'min:0', 'max:64'],
        ]);

        $autre = $appel->interlocuteurDe($user);

        if ($autre) {
            Diffusion::utilisateur($autre->id, 'appel.signal', [
                'appel_id' => $appel->id,
                'type' => $validated['type'],
                'donnees' => array_intersect_key($validated['donnees'], array_flip(['sdp', 'type', 'candidate', 'sdpMid', 'sdpMLineIndex'])),
            ]);
        }

        return response()->json(['relaye' => $autre !== null]);
    }

    /** Appel en cours ou entrant de l'utilisateur (reprise apres rechargement). */
    public function enCours(Request $request): JsonResponse
    {
        self::nettoyer();
        $user = $request->user();

        $appel = Appel::query()
            ->whereIn('statut', Appel::ACTIFS)
            ->where(fn ($q) => $q->where('appelant_id', $user->id)->orWhere('appele_id', $user->id))
            ->latest('id')
            ->first();

        return response()->json(['appel' => $appel ? self::formater($appel, $user) : null]);
    }

    /**
     * Termine les appels abandonnes : sonnerie sans reponse, ou communication
     * restee ouverte apres une coupure (navigateur ferme, reseau perdu).
     */
    public static function nettoyer(): int
    {
        $sonnerie = (int) config('messagerie.appels.sonnerie_secondes', 45);
        $nombre = 0;

        Appel::query()
            ->where('statut', Appel::SONNE)
            ->where('created_at', '<', now()->subSeconds($sonnerie + 15))
            ->each(function (Appel $appel) use (&$nombre) {
                $appel->terminer(Appel::MANQUE);
                self::signalerManque($appel);
                Diffusion::utilisateur($appel->appelant_id, 'appel.termine', ['appel' => self::formater($appel, $appel->appelant)]);
                Diffusion::utilisateur($appel->appele_id, 'appel.termine', ['appel' => self::formater($appel, $appel->appele)]);
                $nombre++;
            });

        Appel::query()
            ->where('statut', Appel::EN_COURS)
            ->where('decroche_le', '<', now()->subHours(4))
            ->each(function (Appel $appel) use (&$nombre) {
                $appel->terminer(Appel::TERMINE);
                $nombre++;
            });

        return $nombre;
    }

    private static function signalerManque(Appel $appel): void
    {
        $appele = $appel->appele;
        $commande = $appel->commande;

        if (! $appele || ! $commande) {
            return;
        }

        Notificateur::envoyer($appele, new AppelManqueNotification(
            appelant: Messagerie::interlocuteur($commande, $appele)['nom'],
            url: route(($appele->id === $commande->client_id ? 'client' : 'prestataire').'.messagerie.show', $commande->id),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public static function formater(Appel $appel, ?User $pour): array
    {
        $commande = $appel->commande;

        return [
            'id' => $appel->id,
            'commande_id' => $appel->commande_id,
            'statut' => $appel->statut,
            'appelant_id' => $appel->appelant_id,
            'appele_id' => $appel->appele_id,
            'sortant' => $pour !== null && $pour->id === $appel->appelant_id,
            'interlocuteur' => $pour && $commande ? Messagerie::interlocuteur($commande, $pour) : null,
            'cree_le' => $appel->created_at?->toIso8601String(),
            'decroche_le' => $appel->decroche_le?->toIso8601String(),
            'termine_le' => $appel->termine_le?->toIso8601String(),
            'duree' => $appel->duree_secondes,
        ];
    }
}
