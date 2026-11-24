<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Review;
use App\Notifications\NewReviewNotification;
use App\Support\Libelle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    public function index(): Response
    {
        $user = Auth::user();

        // Les commandes qui peuvent encore recevoir un avis et les avis deja
        // publies sont pagines separement (deux listes independantes).
        $reviewableCommandes = Commande::where('client_id', $user->id)
            // « completed » est une variante historique acceptee en lecture.
            ->whereIn('statut', [Commande::STATUT_TERMINEE, Commande::STATUT_CONFIRMEE, 'completed'])
            ->with('prestataire.prestataireProfile')
            ->latest()
            ->paginate(5, ['*'], 'avis_page')
            ->withQueryString()
            ->through(fn (Commande $commande) => [
                'id' => $commande->id,
                'prestataire' => $commande->prestataire?->prestataireProfile?->nom_salon ?? $commande->prestataire?->name ?? 'Prestataire',
                'service' => $commande->nom_service ?? 'Service',
                'date' => $commande->date_rendez_vous?->format('d M Y H:i') ?? 'À planifier',
                'can_review' => ! Review::where('commande_id', $commande->id)->exists(),
            ]);

        $reviews = Review::where('client_id', $user->id)
            ->with('prestataire.prestataireProfile')
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Review $review) => [
                'id' => $review->id,
                'prestataire' => $review->prestataire?->prestataireProfile?->nom_salon ?? $review->prestataire?->name ?? 'Prestataire',
                'note' => $review->note,
                'commentaire' => $review->commentaire,
                'date' => $review->created_at?->format('d M Y H:i') ?? 'Aujourd\'hui',
            ]);

        return Inertia::render('Client/Avis', [
            'reviewableCommandes' => $reviewableCommandes,
            'reviews' => $reviews,
        ]);
    }

    public function store(Request $request, Commande $commande): RedirectResponse
    {
        $user = Auth::user();

        // Seul le client de la commande peut laisser un avis.
        $this->authorize('create', [Review::class, $commande]);

        $request->validate([
            'note' => ['required', 'integer', 'min:1', 'max:5'],
            'commentaire' => ['nullable', 'string', 'max:1000'],
        ]);

        $review = Review::updateOrCreate(
            ['commande_id' => $commande->id],
            [
                'client_id' => $user->id,
                'prestataire_id' => $commande->prestataire_id,
                'note' => (int) $request->input('note'),
                'commentaire' => $request->input('commentaire'),
            ]
        );

        $commande->prestataire?->notify(new NewReviewNotification(
            $user->name,
            (int) $request->input('note'),
            $request->input('commentaire') ?? 'Avis laissé par le client.'
        ));

        return redirect()->route('client.avis')->with(
            'success',
            Libelle::message('avis_publie', [], 'Votre avis a bien été publié.')
        );
    }
}
