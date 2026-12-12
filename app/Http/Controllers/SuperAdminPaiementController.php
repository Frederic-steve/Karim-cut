<?php

namespace App\Http\Controllers;

use App\Models\Paiement;
use App\Support\CurrencyFormatter;
use App\Support\Libelle;
use App\Support\RevenusProfessionnel;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Espace super administration : suivi des paiements et des commissions.
 */
class SuperAdminPaiementController extends Controller
{
    /**
     * Filtre interne : uniquement les paiements encaissee.
     */
    private const FILTRE_ENCAISSE = 'encaisse';

    /**
     * Filtre interne : uniquement les paiements en attente.
     */
    private const FILTRE_EN_ATTENTE = 'en_attente';

    /**
     * Liste des transactions de la plateforme.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'statut' => ['nullable', Rule::in([self::FILTRE_ENCAISSE, self::FILTRE_EN_ATTENTE])],
            'moyen' => ['nullable', Rule::in(Paiement::MOYENS_PAIEMENT)],
        ]);

        $terme = trim((string) ($filters['q'] ?? ''));
        $statut = $filters['statut'] ?? null;
        $moyen = $filters['moyen'] ?? null;

        $paiements = Paiement::query()
            ->with(['client:id,name', 'prestataire.prestataireProfile'])
            ->when($statut === self::FILTRE_ENCAISSE, fn ($query) => $query->whereIn('statut', Paiement::STATUTS_PAYES))
            ->when($statut === self::FILTRE_EN_ATTENTE, fn ($query) => $query->where('statut', Paiement::STATUT_EN_ATTENTE))
            ->when($moyen !== null, fn ($query) => $query->where('moyen_paiement', $moyen))
            ->when($terme !== '', function ($query) use ($terme) {
                $query->where(function ($interne) use ($terme) {
                    $interne->where('reference', 'like', "%{$terme}%")
                        ->orWhereHas('client', fn ($client) => $client->where('name', 'like', "%{$terme}%"))
                        ->orWhereHas('prestataire', fn ($prestataire) => $prestataire->where('name', 'like', "%{$terme}%")
                            ->orWhereHas('prestataireProfile', fn ($profil) => $profil->where('nom_salon', 'like', "%{$terme}%")));
                });
            })
            ->latest()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Paiement $paiement) => $this->ligne($paiement));

        $encaisses = Paiement::query()->whereIn('statut', Paiement::STATUTS_PAYES);
        $duMois = (clone $encaisses)->where('created_at', '>=', now()->startOfMonth());

        // Deux canaux, deux situations financieres (spec §19, modele A) :
        //  - `collecteur` : l'argent est passe par le numero de la plateforme,
        //    la commission est prelevee et encaissee, le net est a reverser ;
        //  - `direct` : le client a paye le professionnel sur place (especes,
        //    Mobile Money), l'argent n'est jamais passe par la plateforme :
        //    aucune commission n'est prelevee, le professionnel garde la
        //    totalite du montant.
        $collecte = (clone $encaisses)->where('canal', Paiement::CANAL_COLLECTEUR);
        $direct = (clone $encaisses)->where(function ($query) {
            $query->where('canal', '!=', Paiement::CANAL_COLLECTEUR)->orWhereNull('canal');
        });
        $collecteMois = (clone $collecte)->where('created_at', '>=', now()->startOfMonth());
        $directMois = (clone $direct)->where('created_at', '>=', now()->startOfMonth());

        return Inertia::render('SuperAdmin/Paiements', [
            'paiements' => $paiements,
            'filters' => [
                'q' => $terme,
                'statut' => $statut,
                'moyen' => $moyen,
            ],
            'summary' => [
                // Volume total traite par la plateforme, quel que soit le canal.
                'montant' => CurrencyFormatter::format((clone $encaisses)->sum('montant')),
                // Montant reellement passe par le numero collecteur.
                'montant_encaisse' => CurrencyFormatter::format((clone $collecte)->sum('montant')),
                // Commission prelevee sur les paiements collectes : elle est
                // encaissée par la plateforme.
                'commissions_encaissees' => CurrencyFormatter::format((clone $collecte)->sum('commission')),
                // Reglements faits au salon : le volume qui ne transite pas par
                // la plateforme et sur lequel aucune commission n'est prelevee.
                'reglements_salon' => CurrencyFormatter::format((clone $direct)->sum('montant')),
                // Net a reverser : seul le canal collecteur a fait transiter
                // l'argent par la plateforme. Un reglement direct ne doit pas
                // etre compte comme une somme que la plateforme detient.
                'net' => CurrencyFormatter::format((clone $collecte)->sum('montant_net')),
                'transactions' => (string) (clone $encaisses)->count(),
                'montant_mois' => CurrencyFormatter::format((clone $duMois)->sum('montant')),
                'montant_encaisse_mois' => CurrencyFormatter::format((clone $collecteMois)->sum('montant')),
                'commissions_encaissees_mois' => CurrencyFormatter::format((clone $collecteMois)->sum('commission')),
                'reglements_salon_mois' => CurrencyFormatter::format((clone $directMois)->sum('montant')),
            ],
            'moyens' => collect(Paiement::MOYENS_PAIEMENT)
                ->map(fn (string $moyen) => [
                    'value' => $moyen,
                    'label' => Libelle::moyenPaiement($moyen),
                ])
                ->all(),
        ]);
    }

    /**
     * Ligne d'un paiement.
     *
     * @return array<string, mixed>
     */
    private function ligne(Paiement $paiement): array
    {
        return [
            'id' => $paiement->id,
            'reference' => $paiement->reference ?? 'KC-'.$paiement->id,
            'client' => $paiement->client?->name ?? Libelle::libelle('client_supprime'),
            'prestataire' => $paiement->prestataire?->prestataireProfile?->nom_salon
                ?? $paiement->prestataire?->name
                ?? Libelle::libelle('prestataire_supprime'),
            'montant' => CurrencyFormatter::format($paiement->montant),
            // La commission affichee est celle que la plateforme preleve
            // reellement : aucun reglement au salon n'en supporte (spec §19).
            'commission' => CurrencyFormatter::format(RevenusProfessionnel::commissionApplicable($paiement)),
            'net' => CurrencyFormatter::format(RevenusProfessionnel::revenuPaiement($paiement)),
            'moyen' => Libelle::moyenPaiement($paiement->moyen_paiement),
            'moyen_brut' => $paiement->moyen_paiement,
            'canal' => Libelle::canalPaiement($paiement->canal),
            'canal_brut' => $paiement->canal,
            'statut' => $paiement->statut,
            'statut_libelle' => $paiement->estEncaisse() ? Libelle::libelle('encaisse') : Libelle::libelle('en_attente'),
            'statut_variant' => $paiement->estEncaisse() ? 'emerald' : 'amber',
            'date' => Libelle::dateHeure($paiement->created_at),
        ];
    }
}
