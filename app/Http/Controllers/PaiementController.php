<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Setting;
use App\Notifications\PaymentRecordedNotification;
use App\Support\CurrencyFormatter;
use App\Support\Libelle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class PaiementController extends Controller
{
    public function clientIndex(): Response
    {
        $paiements = Paiement::where('client_id', Auth::id())
            ->with(['commande', 'prestataire.prestataireProfile'])
            ->latest()
            ->get();

        return Inertia::render('Client/Paiements', [
            'paiements' => $paiements->map(function ($paiement) {
                return [
                    'id' => $paiement->id,
                    'prestataire' => $paiement->prestataire?->prestataireProfile?->nom_salon ?? $paiement->prestataire?->name ?? 'Prestataire',
                    'service' => $paiement->commande?->nom_service ?? 'Service',
                    'montant' => CurrencyFormatter::format($paiement->montant),
                    'commission' => CurrencyFormatter::format($paiement->commission),
                    'statut' => $paiement->statut,
                    'moyen' => Libelle::moyenPaiement($paiement->moyen_paiement),
                    'date' => Libelle::dateHeure($paiement->created_at),
                ];
            })->all(),
        ]);
    }

    public function prestataireIndex(): Response
    {
        $paiements = Paiement::where('prestataire_id', Auth::id())
            ->with(['client', 'commande'])
            ->latest()
            ->get();

        return Inertia::render('Prestataire/Paiements', [
            'stats' => [
                ['label' => 'Revenus encaissés', 'value' => CurrencyFormatter::format($paiements->where('statut', 'payé')->sum('montant_net'))],
                ['label' => 'Paiements', 'value' => (string) $paiements->count()],
                ['label' => 'Commission plateforme', 'value' => CurrencyFormatter::format($paiements->sum('commission'))],
            ],
            'paiements' => $paiements->map(function ($paiement) {
                return [
                    'id' => $paiement->id,
                    'client' => $paiement->client?->name ?? 'Client',
                    'service' => $paiement->commande?->nom_service ?? 'Service',
                    'montant' => CurrencyFormatter::format($paiement->montant),
                    'net' => CurrencyFormatter::format($paiement->montant_net),
                    'statut' => $paiement->statut,
                    'moyen' => Libelle::moyenPaiement($paiement->moyen_paiement),
                    'date' => Libelle::dateHeure($paiement->created_at),
                ];
            })->all(),
        ]);
    }

    public function store(Request $request, Commande $commande): RedirectResponse
    {
        $user = Auth::user();

        abort_unless($commande->client_id === $user->id || $commande->prestataire_id === $user->id, 403);

        $commission = (float) Setting::valueFor('commission_plateforme', 5);
        $montant = (int) round((float) ($commande->montant_total ?? 0));
        $commissionMontant = (int) round($montant * ($commission / 100));
        $montantNet = $montant - $commissionMontant;

        $paiement = Paiement::updateOrCreate(
            ['commande_id' => $commande->id],
            [
                'client_id' => $commande->client_id,
                'prestataire_id' => $commande->prestataire_id,
                'montant' => $montant,
                'commission' => $commissionMontant,
                'montant_net' => $montantNet,
                'moyen_paiement' => $request->input('moyen_paiement', 'mobile_money'),
                'statut' => $request->input('statut', 'payé'),
                'reference' => $request->input('reference', 'KC-' . $commande->id),
            ]
        );

        $commande->update(['statut' => 'confirmee']);

        // Le professionnel est prévenu du paiement. On ne notifie qu'a la
        // premiere ecriture : une reecriture du paiement ne doit pas generer
        // une nouvelle notification.
        if ($paiement->wasRecentlyCreated) {
            $commande->prestataire?->notify(new PaymentRecordedNotification(
                clientName: (string) ($commande->client?->name ?? 'Un client'),
                service: (string) $commande->nom_service,
                montant: CurrencyFormatter::format((float) $montant),
                url: route('prestataire.paiements'),
            ));
        }

        return redirect()->back()->with('success', 'Le paiement a bien été enregistré pour la commande #' . $commande->id . '.');
    }
}
