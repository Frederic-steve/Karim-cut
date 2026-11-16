<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Setting;
use App\Support\CurrencyFormatter;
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
            'paiements' => $paiements->isNotEmpty() ? $paiements->map(function ($paiement) {
                return [
                    'id' => $paiement->id,
                    'prestataire' => $paiement->prestataire?->prestataireProfile?->nom_salon ?? $paiement->prestataire?->name ?? 'Prestataire',
                    'service' => $paiement->commande?->nom_service ?? 'Service',
                    'montant' => CurrencyFormatter::format($paiement->montant),
                    'commission' => CurrencyFormatter::format($paiement->commission),
                    'statut' => $paiement->statut,
                    'moyen' => $paiement->moyen_paiement,
                    'date' => $paiement->created_at?->format('d M Y H:i') ?? 'Aujourd\'hui',
                ];
            })->all() : [
                [
                    'id' => 'demo-1',
                    'prestataire' => 'KARIM CUT Bonamoussadi',
                    'service' => 'Coupe classique',
                    'montant' => CurrencyFormatter::format(12000),
                    'commission' => CurrencyFormatter::format(600),
                    'statut' => 'payé',
                    'moyen' => 'mobile_money',
                    'date' => '07 Oct 2026',
                ],
            ],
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
                ['label' => 'Revenus', 'value' => CurrencyFormatter::format($paiements->sum('montant_net'))],
                ['label' => 'Paiements', 'value' => (string) $paiements->count()],
                ['label' => 'Commission', 'value' => CurrencyFormatter::format($paiements->sum('commission'))],
            ],
            'paiements' => $paiements->isNotEmpty() ? $paiements->map(function ($paiement) {
                return [
                    'id' => $paiement->id,
                    'client' => $paiement->client?->name ?? 'Client',
                    'service' => $paiement->commande?->nom_service ?? 'Service',
                    'montant' => CurrencyFormatter::format($paiement->montant),
                    'net' => CurrencyFormatter::format($paiement->montant_net),
                    'statut' => $paiement->statut,
                    'date' => $paiement->created_at?->format('d M Y H:i') ?? 'Aujourd\'hui',
                ];
            })->all() : [
                [
                    'id' => 'demo-p1',
                    'client' => 'Amina B.',
                    'service' => 'Braids premium',
                    'montant' => CurrencyFormatter::format(10000),
                    'net' => CurrencyFormatter::format(9500),
                    'statut' => 'payé',
                    'date' => '07 Oct 2026',
                ],
            ],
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

        return redirect()->back()->with('success', 'Le paiement a bien été enregistré pour la commande #' . $commande->id . '.');
    }
}
