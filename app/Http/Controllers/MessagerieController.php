<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Message;
use App\Models\User;
use App\Notifications\NewMessageNotification;
use App\Support\Libelle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class MessagerieController extends Controller
{
    /**
     * Nombre de conversations affichees par page.
     */
    private const PAR_PAGE = 20;

    public function clientIndex(): Response
    {
        return $this->inboxFor('client');
    }

    public function prestataireIndex(): Response
    {
        return $this->inboxFor('prestataire');
    }

    private function inboxFor(string $role): Response
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->role === $role, 403);
        $relation = $role === 'client' ? $user->commandesClient() : $user->commandesPrestataire();

        $conversations = $relation
            ->whereHas('messages')
            ->with(['client:id,name', 'prestataire.prestataireProfile', 'messages' => fn ($query) => $query->latest()->limit(1)])
            ->withCount(['messages as unread_count' => fn ($query) => $query
                ->where('user_id', '!=', $user->id)
                ->whereNull('lu_le')])
            ->latest('updated_at')
            ->paginate(self::PAR_PAGE)
            ->withQueryString()
            ->through(function (Commande $commande) use ($role): array {
                $lastMessage = $commande->messages->first();

                return [
                    'commande_id' => $commande->id,
                    'interlocuteur' => $role === 'client'
                        ? ($commande->prestataire?->prestataireProfile?->nom_salon ?? $commande->prestataire?->name ?? 'Prestataire')
                        : ($commande->client?->name ?? 'Client'),
                    'service' => $commande->nom_service,
                    'date' => $lastMessage?->created_at?->format('d/m/Y H:i'),
                    'dernier_message' => $lastMessage?->contenu,
                    'non_lus' => $commande->unread_count,
                    'url' => route($role.'.messagerie.show', $commande->id),
                ];
            });

        return Inertia::render('Messagerie/Index', [
            'conversations' => $conversations,
            'role' => $role,
        ]);
    }

    public function show(Commande $commande): Response
    {
        $user = Auth::user();

        // La conversation est reservee au client et au professionnel concernes.
        $this->authorize('view', [Message::class, $commande]);

        $commande->messages()
            ->where('user_id', '!=', $user->id)
            ->whereNull('lu_le')
            ->update(['lu_le' => now()]);

        return Inertia::render('Messagerie/Show', [
            'commande' => [
                'id' => $commande->id,
                'service' => $commande->nom_service,
                'date' => $commande->date_rendez_vous?->format('d/m/Y H:i'),
                'interlocuteur' => $user->id === $commande->client_id
                    ? ($commande->prestataire?->prestataireProfile?->nom_salon ?? $commande->prestataire?->name ?? 'Prestataire')
                    : ($commande->client?->name ?? 'Client'),
                'isPrestataire' => $user->id === $commande->prestataire_id,
            ],
            'authUserId' => $user->id,
            'messages' => $commande->messages()->with('auteur:id,name')->oldest()->get()->map(fn (Message $message) => [
                'id' => $message->id,
                'auteur_id' => $message->user_id,
                'auteur' => $message->auteur?->name ?? Libelle::libelle('compte_supprime'),
                'contenu' => $message->contenu,
                'date' => $message->created_at?->format('d/m/Y H:i'),
                'lu' => $message->lu_le !== null,
            ])->all(),
        ]);
    }

    public function store(Request $request, Commande $commande): RedirectResponse
    {
        $user = $request->user();

        // Seuls les participants de la commande peuvent ecrire dans la
        // conversation.
        $this->authorize('create', [Message::class, $commande]);

        $validated = $request->validate([
            'contenu' => ['required', 'string', 'max:3000'],
        ]);

        $message = $commande->messages()->create([
            'user_id' => $user->id,
            'contenu' => trim($validated['contenu']),
        ]);

        // L'interlocuteur est prévenu, quel que soit le sens de l'échange :
        // un message du client notifie le professionnel, un message du
        // professionnel notifie le client.
        $estClient = $user->id === $commande->client_id;
        $destinataire = $estClient ? $commande->prestataire : $commande->client;

        $destinataire?->notify(new NewMessageNotification(
            auteurName: (string) $user->name,
            contenu: (string) $message->contenu,
            url: route($estClient ? 'prestataire.messagerie.show' : 'client.messagerie.show', $commande->id),
        ));

        return back()->with(
            'success',
            Libelle::message('message_envoye', [], 'Votre message a été envoyé.')
        );
    }
}
