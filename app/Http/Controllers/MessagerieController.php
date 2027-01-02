<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Message;
use App\Models\User;
use App\Support\Libelle;
use App\Support\Messagerie\Messagerie;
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

    private function inboxFor(string $role, ?Commande $ouverte = null): Response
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
            // Interface a deux colonnes : la liste et la conversation ouverte
            // sont chargees en JSON (routes/messagerie.php), sans rechargement.
            'commandeOuverte' => $ouverte?->id,
            'moi' => ['id' => $user->id, 'nom' => $user->name],
            'limites' => [
                'texte_max' => (int) config('messagerie.texte_max'),
                'modification_minutes' => (int) config('messagerie.modification_minutes'),
                'images' => config('messagerie.images'),
                'video' => config('messagerie.video'),
                'audio' => config('messagerie.audio'),
            ],
        ]);
    }

    public function show(Commande $commande): Response
    {
        $user = Auth::user();

        // La conversation est reservee au client et au professionnel concernes.
        $this->authorize('view', [Message::class, $commande]);

        // Ouvrir la conversation, c'est la lire : les messages recus passent
        // en « lu » (deux coches chez l'expediteur).
        Messagerie::marquerLus($commande, $user);

        return $this->inboxFor($user->id === $commande->client_id ? 'client' : 'prestataire', $commande);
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

        // Meme service que la messagerie en temps reel : notification de
        // l'interlocuteur et diffusion aux clients connectes.
        Messagerie::envoyer($commande, $user, $validated['contenu']);

        return back()->with(
            'success',
            Libelle::message('message_envoye', [], 'Votre message a été envoyé.')
        );
    }
}
