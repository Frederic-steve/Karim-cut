<?php

namespace App\Http\Controllers;

use App\Models\Appel;
use App\Models\Commande;
use App\Models\Message;
use App\Models\PieceJointe;
use App\Support\Messagerie\Diffusion;
use App\Support\Messagerie\Messagerie;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Messagerie en JSON : utilisee par la page Vue (session) et par Android
 * (jeton Sanctum, prefixe /api/v1). Toutes les regles sont verifiees ici.
 */
class MessagerieApiController extends Controller
{
    private function estApi(Request $request): bool
    {
        return $request->is('api/*');
    }

    public function conversations(Request $request): JsonResponse
    {
        $request->validate(['q' => ['nullable', 'string', 'max:80']]);

        return response()->json([
            'conversations' => Messagerie::conversationsPour($request->user(), $request->query('q'), $this->estApi($request)),
        ]);
    }

    /**
     * Historique, du plus ancien au plus recent, par pages de 30 ;
     * `avant=<id>` charge la page precedente (chargement progressif).
     */
    public function messages(Request $request, Commande $commande): JsonResponse
    {
        $this->authorize('view', [Message::class, $commande]);
        $request->validate(['avant' => ['nullable', 'integer', 'min:1']]);

        $parPage = (int) config('messagerie.par_page', 30);
        $lot = $commande->messages()
            ->with('piecesJointes')
            ->when($request->integer('avant') > 0, fn ($q) => $q->where('id', '<', $request->integer('avant')))
            ->orderByDesc('id')
            ->limit($parPage + 1)
            ->get();

        $user = $request->user();
        $api = $this->estApi($request);

        return response()->json([
            'conversation' => Messagerie::formaterConversation(
                $commande->load(['client:id,name', 'prestataire:id,name', 'prestataire.prestataireProfile']),
                $user,
                DB::table('conversations_epinglees')->where('user_id', $user->id)->where('commande_id', $commande->id)->exists(),
                $api,
            ),
            'messages' => $lot->take($parPage)->reverse()->values()->map(fn (Message $m) => Messagerie::formaterMessage($m, $user, $api)),
            'plus_anciens' => $lot->count() > $parPage,
            // Appels de la conversation, a intercaler dans le fil par date.
            'appels' => $request->integer('avant') > 0 ? [] : Appel::query()
                ->where('commande_id', $commande->id)
                ->whereNotIn('statut', Appel::ACTIFS)
                ->latest('id')
                ->limit(30)
                ->get()
                ->map(fn (Appel $appel) => AppelController::formater($appel->setRelation('commande', $commande), $user))
                ->values(),
            'modification_minutes' => (int) config('messagerie.modification_minutes', 15),
        ]);
    }

    public function envoyer(Request $request, Commande $commande): JsonResponse
    {
        $this->authorize('create', [Message::class, $commande]);

        $images = config('messagerie.images');
        $video = config('messagerie.video');
        $audio = config('messagerie.audio');

        $validated = $request->validate([
            'contenu' => ['nullable', 'string', 'max:'.config('messagerie.texte_max', 3000)],
            'client_uuid' => ['nullable', 'uuid'],
            'images' => ['nullable', 'array', 'max:'.$images['max_fichiers']],
            // `mimetypes` lit le type reel du fichier (finfo), `extensions`
            // controle le nom : les deux doivent concorder.
            'images.*' => ['file', 'mimetypes:'.implode(',', $images['mimes']), 'extensions:'.implode(',', $images['extensions']), 'max:'.$images['taille_max_ko']],
            'video' => ['nullable', 'file', 'mimetypes:'.implode(',', $video['mimes']), 'extensions:'.implode(',', $video['extensions']), 'max:'.$video['taille_max_ko']],
            'audio' => ['nullable', 'file', 'mimetypes:'.implode(',', $audio['mimes']), 'extensions:'.implode(',', $audio['extensions']), 'max:'.$audio['taille_max_ko']],
            'duree' => ['nullable', 'integer', 'min:0', 'max:'.max($video['duree_max_secondes'], $audio['duree_max_secondes'])],
        ]);

        $fichiersImages = $request->file('images', []);
        $fichierVideo = $request->file('video');
        $fichierAudio = $request->file('audio');
        $texte = trim((string) ($validated['contenu'] ?? ''));

        $types = (int) ($fichiersImages !== []) + (int) ($fichierVideo !== null) + (int) ($fichierAudio !== null);

        if ($types > 1) {
            return response()->json(['message' => __('ui.messagerie.erreurs.un_type')], 422);
        }

        if ($types === 0 && $texte === '') {
            return response()->json(['message' => __('ui.messagerie.erreurs.vide'), 'errors' => ['contenu' => [__('ui.messagerie.erreurs.vide')]]], 422);
        }

        $duree = isset($validated['duree']) ? (int) $validated['duree'] : null;

        if ($fichierVideo && $duree !== null && $duree > $video['duree_max_secondes']) {
            return response()->json(['message' => __('ui.messagerie.erreurs.video_trop_longue', ['secondes' => $video['duree_max_secondes']])], 422);
        }

        if ($fichierAudio && $duree !== null && $duree > $audio['duree_max_secondes']) {
            return response()->json(['message' => __('ui.messagerie.erreurs.audio_trop_long', ['secondes' => $audio['duree_max_secondes']])], 422);
        }

        // Une image doit etre une vraie image lisible (pas un fichier deguise).
        foreach ($fichiersImages as $image) {
            if (@getimagesize($image->getRealPath()) === false) {
                return response()->json(['message' => __('ui.messagerie.erreurs.image_invalide')], 422);
            }
        }

        [$message, $nouveau] = Messagerie::envoyer(
            $commande,
            $request->user(),
            $texte,
            $fichiersImages,
            $fichierVideo,
            $fichierAudio,
            $duree,
            $validated['client_uuid'] ?? null,
        );

        return response()->json([
            'message' => Messagerie::formaterMessage($message, $request->user(), $this->estApi($request)),
        ], $nouveau ? 201 : 200);
    }

    public function modifier(Request $request, Message $message): JsonResponse
    {
        $user = $request->user();
        $this->authorize('view', [Message::class, $message->commande]);

        // Seul l'auteur, et seulement dans le delai configure.
        abort_unless($message->user_id === $user->id, 403);

        if (! $message->modifiablePar($user)) {
            return response()->json(['message' => __('ui.messagerie.erreurs.modification_expiree', ['minutes' => config('messagerie.modification_minutes')])], 422);
        }

        $validated = $request->validate([
            'contenu' => ['required', 'string', 'max:'.config('messagerie.texte_max', 3000)],
        ]);

        $texte = trim($validated['contenu']);

        if ($texte !== $message->contenu) {
            $message->update(['contenu' => $texte, 'modifie_le' => now()]);
        }

        $message->load('piecesJointes');
        $destinataire = $user->id === $message->commande->client_id ? $message->commande->prestataire : $message->commande->client;

        Diffusion::conversation($message->commande_id, 'message.modifie', [
            'message' => Messagerie::formaterMessage($message, $destinataire ?? $user),
        ], saufMoi: true);

        return response()->json(['message' => Messagerie::formaterMessage($message, $user, $this->estApi($request))]);
    }

    public function lire(Request $request, Commande $commande): JsonResponse
    {
        $this->authorize('view', [Message::class, $commande]);

        return response()->json(['ids' => Messagerie::marquerLus($commande, $request->user())]);
    }

    public function epingler(Request $request, Commande $commande): JsonResponse
    {
        $this->authorize('view', [Message::class, $commande]);
        $request->validate(['epinglee' => ['required', 'boolean']]);
        $user = $request->user();

        if ($request->boolean('epinglee')) {
            DB::table('conversations_epinglees')->insertOrIgnore([
                'user_id' => $user->id,
                'commande_id' => $commande->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            DB::table('conversations_epinglees')->where('user_id', $user->id)->where('commande_id', $commande->id)->delete();
        }

        return response()->json(['epinglee' => $request->boolean('epinglee')]);
    }

    /**
     * Sert un fichier aux seuls participants de la conversation, avec prise
     * en charge des requetes partielles (lecture video et audio).
     */
    public function piece(Request $request, PieceJointe $piece): BinaryFileResponse
    {
        $this->authorize('view', [Message::class, $piece->message->commande]);

        $disque = Storage::disk(Messagerie::DISQUE);
        abort_unless($disque->exists($piece->chemin), 404);

        $reponse = response()->file($disque->path($piece->chemin), [
            'Content-Type' => $piece->mime,
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);

        $nom = $piece->nom_original ?: basename($piece->chemin);
        $reponse->setContentDisposition($request->boolean('telecharger') ? 'attachment' : 'inline', $nom, 'fichier');

        return $reponse;
    }

    /** Limites a afficher dans l'interface (et a respecter par Android). */
    public function limites(): JsonResponse
    {
        return response()->json([
            'texte_max' => config('messagerie.texte_max'),
            'modification_minutes' => config('messagerie.modification_minutes'),
            'images' => collect(config('messagerie.images'))->only(['max_fichiers', 'taille_max_ko', 'mimes']),
            'video' => collect(config('messagerie.video'))->only(['taille_max_ko', 'duree_max_secondes', 'mimes']),
            'audio' => collect(config('messagerie.audio'))->only(['taille_max_ko', 'duree_max_secondes', 'mimes']),
        ]);
    }
}
