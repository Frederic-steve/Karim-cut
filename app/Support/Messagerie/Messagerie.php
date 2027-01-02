<?php

namespace App\Support\Messagerie;

use App\Models\Commande;
use App\Models\Message;
use App\Models\PieceJointe;
use App\Models\User;
use App\Notifications\NewMessageNotification;
use App\Support\Notificateur;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Coeur de la messagerie : un seul code pour le site web et l'API Android.
 *
 * Une conversation est attachee a une commande (reservation) : elle reunit
 * son client et son professionnel. Les fichiers sont sur le disque prive.
 */
final class Messagerie
{
    /** Disque prive des pieces jointes (pas d'adresse publique). */
    public const DISQUE = 'local';

    /**
     * Conversations d'un utilisateur, epinglees d'abord puis par activite.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function conversationsPour(User $user, ?string $recherche = null, bool $api = false): Collection
    {
        $epinglees = DB::table('conversations_epinglees')->where('user_id', $user->id)->pluck('commande_id')->all();

        $commandes = Commande::query()
            ->where(fn ($q) => $q->where('client_id', $user->id)->orWhere('prestataire_id', $user->id))
            ->whereHas('messages')
            ->with([
                'client:id,name',
                'prestataire:id,name',
                'prestataire.prestataireProfile:id,user_id,nom_salon,photo_vitrine',
                'messages' => fn ($q) => $q->latest('id')->limit(1),
            ])
            ->withCount(['messages as non_lus' => fn ($q) => $q->where('user_id', '!=', $user->id)->whereNull('lu_le')])
            ->withMax('messages', 'id')
            ->when($recherche !== null && trim($recherche) !== '', function ($q) use ($recherche, $user) {
                $terme = '%'.trim($recherche).'%';
                $q->where(function ($r) use ($terme, $user) {
                    $r->where('nom_service', 'like', $terme)
                        ->orWhereHas('messages', fn ($m) => $m->where('contenu', 'like', $terme))
                        ->orWhereHas('client', fn ($c) => $c->where('name', 'like', $terme)->where('id', '!=', $user->id))
                        ->orWhereHas('prestataire.prestataireProfile', fn ($p) => $p->where('nom_salon', 'like', $terme));
                });
            })
            ->limit(100)
            ->get();

        return $commandes
            ->map(fn (Commande $commande) => self::formaterConversation($commande, $user, in_array($commande->id, $epinglees, true), $api))
            ->sortBy([
                fn ($a, $b) => $b['epinglee'] <=> $a['epinglee'],
                fn ($a, $b) => strcmp((string) ($b['dernier_message']['envoye_le'] ?? ''), (string) ($a['dernier_message']['envoye_le'] ?? '')),
            ])
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    public static function formaterConversation(Commande $commande, User $user, bool $epinglee = false, bool $api = false): array
    {
        $dernier = $commande->relationLoaded('messages') ? $commande->messages->first() : $commande->messages()->latest('id')->first();

        return [
            'commande_id' => $commande->id,
            'interlocuteur' => self::interlocuteur($commande, $user),
            'service' => $commande->nom_service,
            'rendez_vous' => $commande->date_rendez_vous?->toIso8601String(),
            'dernier_message' => $dernier ? [
                'extrait' => self::extrait($dernier),
                'type' => $dernier->type,
                'envoye_le' => $dernier->created_at?->toIso8601String(),
                'de_moi' => $dernier->user_id === $user->id,
                'lu' => $dernier->lu_le !== null,
            ] : null,
            'non_lus' => (int) ($commande->non_lus ?? $commande->messages()->where('user_id', '!=', $user->id)->whereNull('lu_le')->count()),
            'epinglee' => $epinglee,
            'url' => $api ? null : route(($user->id === $commande->client_id ? 'client' : 'prestataire').'.messagerie.show', $commande->id),
        ];
    }

    /**
     * @return array{id: int|null, nom: string, photo: string|null, role: string}
     */
    public static function interlocuteur(Commande $commande, User $user): array
    {
        if ($user->id === $commande->client_id) {
            $profil = $commande->prestataire?->prestataireProfile;

            return [
                'id' => $commande->prestataire_id,
                'nom' => $profil?->nom_salon ?: ($commande->prestataire?->name ?? 'Prestataire'),
                'photo' => $profil?->photo_vitrine ? Storage::disk('public')->url($profil->photo_vitrine) : null,
                'role' => 'prestataire',
            ];
        }

        return [
            'id' => $commande->client_id,
            'nom' => $commande->client?->name ?? 'Client',
            'photo' => null,
            'role' => 'client',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function formaterMessage(Message $message, User $lecteur, bool $api = false): array
    {
        $moi = $message->user_id === $lecteur->id;
        $minutes = (int) config('messagerie.modification_minutes', 15);

        return [
            'id' => $message->id,
            'client_uuid' => $moi ? $message->client_uuid : null,
            'commande_id' => $message->commande_id,
            'auteur_id' => $message->user_id,
            'de_moi' => $moi,
            'type' => $message->type,
            'contenu' => $message->contenu,
            'envoye_le' => $message->created_at?->toIso8601String(),
            'lu_le' => $message->lu_le?->toIso8601String(),
            'modifie_le' => $message->modifie_le?->toIso8601String(),
            'modifiable_jusqu_a' => $moi && $message->contenu !== null
                ? $message->created_at?->copy()->addMinutes($minutes)->toIso8601String()
                : null,
            'pieces' => $message->piecesJointes->map(fn (PieceJointe $piece) => [
                'id' => $piece->id,
                'type' => $piece->type,
                'mime' => $piece->mime,
                'taille' => $piece->taille,
                'duree' => $piece->duree_secondes,
                'largeur' => $piece->largeur,
                'hauteur' => $piece->hauteur,
                'url' => route($api ? 'api.v1.messagerie.piece' : 'messagerie.piece', $piece->id),
            ])->values()->all(),
        ];
    }

    /** Texte court pour la liste des conversations et les notifications. */
    public static function extrait(Message $message): string
    {
        return match ($message->type) {
            Message::TYPE_IMAGE => trim(__('ui.messagerie.extrait.image').' '.($message->contenu ?? '')),
            Message::TYPE_VIDEO => trim(__('ui.messagerie.extrait.video').' '.($message->contenu ?? '')),
            Message::TYPE_AUDIO => __('ui.messagerie.extrait.audio'),
            default => Str::limit(trim(preg_replace('/\s+/', ' ', (string) $message->contenu) ?? ''), 90),
        };
    }

    /**
     * Enregistre un message et ses fichiers, puis previent l'interlocuteur.
     *
     * Anti-doublon : un meme `client_uuid` renvoye par le meme auteur (double
     * clic, nouvel essai apres coupure reseau) rend le message deja cree.
     *
     * @param  list<UploadedFile>  $images
     * @return array{0: Message, 1: bool} message et « vient d'etre cree »
     */
    public static function envoyer(
        Commande $commande,
        User $auteur,
        ?string $contenu,
        array $images = [],
        ?UploadedFile $video = null,
        ?UploadedFile $audio = null,
        ?int $duree = null,
        ?string $clientUuid = null,
    ): array {
        if ($clientUuid !== null) {
            $existant = Message::query()->where('user_id', $auteur->id)->where('client_uuid', $clientUuid)->first();

            if ($existant) {
                return [$existant->load('piecesJointes'), false];
            }
        }

        $type = match (true) {
            $audio !== null => Message::TYPE_AUDIO,
            $video !== null => Message::TYPE_VIDEO,
            $images !== [] => Message::TYPE_IMAGE,
            default => Message::TYPE_TEXTE,
        };

        $contenu = $contenu !== null && trim($contenu) !== '' ? trim($contenu) : null;
        $chemins = [];

        try {
            $message = DB::transaction(function () use ($commande, $auteur, $type, $contenu, $images, $video, $audio, $duree, $clientUuid, &$chemins) {
                $message = $commande->messages()->create([
                    'user_id' => $auteur->id,
                    'type' => $type,
                    'contenu' => $type === Message::TYPE_AUDIO ? null : $contenu,
                    'client_uuid' => $clientUuid,
                ]);

                foreach ($images as $image) {
                    $chemins[] = self::stocker($message, $commande, $image, Message::TYPE_IMAGE, null);
                }

                if ($video) {
                    $chemins[] = self::stocker($message, $commande, $video, Message::TYPE_VIDEO, $duree);
                }

                if ($audio) {
                    $chemins[] = self::stocker($message, $commande, $audio, Message::TYPE_AUDIO, $duree);
                }

                // La conversation remonte en tete de liste.
                $commande->touch();

                return $message;
            });
        } catch (\Throwable $exception) {
            // Rien n'est enregistre : on retire les fichiers deja ecrits.
            Storage::disk(self::DISQUE)->delete($chemins);

            throw $exception;
        }

        $message->load('piecesJointes');
        self::prevenir($commande, $auteur, $message);

        return [$message, true];
    }

    private static function stocker(Message $message, Commande $commande, UploadedFile $fichier, string $type, ?int $duree): string
    {
        // L'extension vient du type reel du fichier, jamais du nom envoye.
        $extension = $fichier->guessExtension() ?: 'bin';
        $chemin = $fichier->storeAs("messagerie/{$commande->id}", Str::uuid().'.'.$extension, self::DISQUE);

        $dimensions = $type === Message::TYPE_IMAGE ? @getimagesize($fichier->getRealPath()) : false;

        $message->piecesJointes()->create([
            'type' => $type,
            'chemin' => $chemin,
            'mime' => (string) $fichier->getMimeType(),
            'taille' => (int) $fichier->getSize(),
            'duree_secondes' => $duree,
            'largeur' => $dimensions ? min(65535, (int) $dimensions[0]) : null,
            'hauteur' => $dimensions ? min(65535, (int) $dimensions[1]) : null,
            'nom_original' => Str::limit($fichier->getClientOriginalName(), 180, ''),
        ]);

        return $chemin;
    }

    /** Temps reel + notification de l'interlocuteur. */
    private static function prevenir(Commande $commande, User $auteur, Message $message): void
    {
        $destinataire = $auteur->id === $commande->client_id ? $commande->prestataire : $commande->client;

        Diffusion::conversation($commande->id, 'message.envoye', [
            'message' => self::formaterMessage($message, $destinataire ?? $auteur),
        ], saufMoi: true);

        if (! $destinataire) {
            return;
        }

        Diffusion::utilisateur($destinataire->id, 'conversation.activite', [
            'commande_id' => $commande->id,
            'non_lus' => $commande->messages()->where('user_id', '!=', $destinataire->id)->whereNull('lu_le')->count(),
            'extrait' => self::extrait($message),
            'type' => $message->type,
            'envoye_le' => $message->created_at?->toIso8601String(),
            'auteur' => self::interlocuteur($commande, $destinataire)['nom'],
        ]);

        $estClient = $auteur->id === $commande->client_id;

        Notificateur::envoyer($destinataire, new NewMessageNotification(
            auteurName: (string) $auteur->name,
            contenu: self::extrait($message),
            url: route($estClient ? 'prestataire.messagerie.show' : 'client.messagerie.show', $commande->id),
        ));
    }

    /**
     * Marque comme lus les messages recus, quand la conversation est
     * reellement consultee (et non a la simple connexion).
     *
     * @return list<int> identifiants marques
     */
    public static function marquerLus(Commande $commande, User $lecteur): array
    {
        $ids = $commande->messages()
            ->where('user_id', '!=', $lecteur->id)
            ->whereNull('lu_le')
            ->pluck('id')
            ->all();

        if ($ids === []) {
            return [];
        }

        $maintenant = now();
        Message::query()->whereIn('id', $ids)->update(['lu_le' => $maintenant]);

        Diffusion::conversation($commande->id, 'messages.lus', [
            'ids' => $ids,
            'lu_le' => $maintenant->toIso8601String(),
            'lecteur_id' => $lecteur->id,
        ]);

        Diffusion::utilisateur($lecteur->id, 'conversation.activite', [
            'commande_id' => $commande->id,
            'non_lus' => 0,
        ]);

        return array_map('intval', $ids);
    }
}
