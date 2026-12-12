<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Paiement;
use App\Notifications\CashPaymentRecordedNotification;
use App\Notifications\PaymentRecordedNotification;
use App\Support\CommissionPlateforme;
use App\Support\CurrencyFormatter;
use App\Support\Libelle;
use App\Support\Notificateur;
use App\Support\RevenusProfessionnel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PaiementController extends Controller
{
    public function clientIndex(): Response
    {
        $paiements = Paiement::where('client_id', Auth::id())
            ->with(['commande', 'prestataire.prestataireProfile'])
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Paiement $paiement) => [
                'id' => $paiement->id,
                'prestataire' => $paiement->prestataire?->prestataireProfile?->nom_salon ?? $paiement->prestataire?->name ?? 'Prestataire',
                'service' => $paiement->commande?->nom_service ?? 'Service',
                'montant' => CurrencyFormatter::format($paiement->montant),
                // La commission affichee est celle que la plateforme preleve
                // reellement : un reglement au salon n'en supporte aucune.
                'commission' => CurrencyFormatter::format(RevenusProfessionnel::commissionApplicable($paiement)),
                'statut' => $paiement->statut,
                'moyen' => Libelle::moyenPaiement($paiement->moyen_paiement),
                'canal' => Libelle::canalPaiement($paiement->canal),
                'canal_brut' => $paiement->canal,
                'date' => Libelle::dateHeure($paiement->created_at),
            ]);

        return Inertia::render('Client/Paiements', [
            'paiements' => $paiements,
        ]);
    }

    public function prestataireIndex(): Response
    {
        $base = Paiement::where('prestataire_id', Auth::id());

        // Les revenus du professionnel ne se mesurent pas de la meme facon
        // selon le canal (spec §19) : un reglement au salon lui laisse la
        // totalite du montant, un reglement passe par le collecteur lui laisse
        // le net, la commission ayant ete prelevee par la plateforme.
        $revenus = RevenusProfessionnel::calculer((int) Auth::id());

        // Les statistiques portent sur l'ensemble des paiements du
        // professionnel, pas sur la seule page affichee.
        $stats = [
            ['label' => Libelle::libelle('revenus_encaisse'), 'value' => CurrencyFormatter::format($revenus['revenus']), 'hint' => Libelle::message('revenus_detail', [
                'direct' => CurrencyFormatter::format($revenus['direct']),
                'collecteur' => CurrencyFormatter::format($revenus['collecteur']),
            ], '')],
            ['label' => Libelle::libelle('paiements'), 'value' => (string) (clone $base)->count()],
            // Seule la commission reellement prelevee par la plateforme est
            // comptee : celle du canal direct n'a jamais ete encaissee.
            ['label' => Libelle::libelle('commission_plateforme'), 'value' => CurrencyFormatter::format($revenus['commission']), 'hint' => Libelle::libelle('commission_prelevee')],
        ];

        $paiements = (clone $base)
            ->with(['client', 'commande', 'virement'])
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Paiement $paiement) => [
                'id' => $paiement->id,
                'client' => $paiement->client?->name ?? 'Client',
                'service' => $paiement->commande?->nom_service ?? 'Service',
                'montant' => CurrencyFormatter::format($paiement->montant),
                'net' => CurrencyFormatter::format($paiement->montant_net),
                // Ce que le professionnel gagne sur ce reglement : la totalite
                // du montant au salon, le net apres commission par le collecteur.
                'revenu' => CurrencyFormatter::format(RevenusProfessionnel::revenuPaiement($paiement)),
                'statut' => $paiement->statut,
                'moyen' => Libelle::moyenPaiement($paiement->moyen_paiement),
                'canal' => Libelle::canalPaiement($paiement->canal),
                // Reversement du net vers le compte du professionnel : il
                // reste « a virer » tant que l'administration ne l'a pas execute.
                'virement_statut' => $paiement->virement?->statut,
                'virement_libelle' => $paiement->virement
                    ? Libelle::statutVirement($paiement->virement->statut)
                    : null,
                'virement_variant' => $paiement->virement
                    ? Libelle::statutVirementVariant($paiement->virement->statut)
                    : null,
                'date' => Libelle::dateHeure($paiement->created_at),
            ]);

        return Inertia::render('Prestataire/Paiements', [
            'stats' => $stats,
            'paiements' => $paiements,
        ]);
    }

    public function store(Request $request, Commande $commande): RedirectResponse
    {
        // Seul un participant de la commande peut enregistrer un paiement, et
        // seulement si la commande est payable et sans paiement deja pose.
        $this->authorize('create', [Paiement::class, $commande]);

        // Seul le moyen de paiement vient du navigateur, et uniquement s'il
        // appartient a la liste blanche serveur.
        $validated = $request->validate([
            'moyen_paiement' => ['nullable', Rule::in(Paiement::MOYENS_PAIEMENT)],
        ]);

        $moyen = $validated['moyen_paiement'] ?? 'mobile_money';

        return DB::transaction(function () use ($commande, $moyen) {
            // La commande est relue sous verrou : deux enregistrements de
            // paiement simultanes ne peuvent pas creer deux lignes.
            $commande = Commande::whereKey($commande->getKey())->lockForUpdate()->firstOrFail();

            if (! $commande->peutEtrePayee()) {
                return back()->with(
                    'error',
                    Libelle::message(
                        'commande_annulee_paiement',
                        [],
                        'Cette commande est annulée : aucun paiement ne peut être enregistré.'
                    )
                );
            }

            // Un paiement existant n'est jamais reecrit (ni son montant, ni
            // son statut, ni sa reference).
            if ($commande->paiement()->exists()) {
                return back()->with(
                    'error',
                    Libelle::message('paiement_deja_enregistre', [], 'Un paiement est déjà enregistré pour cette commande.')
                );
            }

            // Le taux de commission est fige sur la commande au moment de la
            // reservation : le taux global peut avoir change depuis, l'historique
            // financier ne doit pas bouger. Les commandes anterieures (sans
            // taux fige) utilisent le taux global actuel.
            // Règlement direct : l'argent reste chez le professionnel, la
            // plateforme ne preleve aucune commission (spec §19, modele A).
            $repartition = CommissionPlateforme::repartition($commande, Paiement::CANAL_DIRECT);

            $montant = $repartition['montant'];
            $commissionMontant = $repartition['commission'];
            $montantNet = $repartition['montant_net'];

            Paiement::create([
                'commande_id' => $commande->id,
                'client_id' => $commande->client_id,
                'prestataire_id' => $commande->prestataire_id,
                'montant' => $montant,
                'commission' => $commissionMontant,
                'montant_net' => $montantNet,
                'moyen_paiement' => $moyen,
                // Le statut est decide par le serveur, jamais par le navigateur.
                'statut' => Paiement::STATUT_PAYE,
                // La reference est generee par le serveur.
                'reference' => $this->genererReference($commande),
            ]);

            // La commande passe en « confirmee » si elle etait encore en
            // attente : un statut deja avance (terminee) n'est pas ecrase.
            if ($commande->statut === Commande::STATUT_EN_ATTENTE) {
                $commande->update(['statut' => Commande::STATUT_CONFIRMEE]);
            }

            // Le professionnel est prévenu du paiement.
            $commande->prestataire?->notify(new PaymentRecordedNotification(
                clientName: (string) ($commande->client?->name ?? 'Un client'),
                service: (string) $commande->nom_service,
                montant: CurrencyFormatter::format((float) $montant),
                url: route('prestataire.paiements'),
            ));

            return back()->with(
                'success',
                Libelle::message(
                    'paiement_enregistre',
                    ['id' => $commande->id],
                    'Le paiement a bien été enregistré pour la commande #'.$commande->id.'.'
                )
            );
        });
    }

    /**
     * Enregistre un reglement recu au salon par le professionnel.
     *
     * Le professionnel encaisse lui-meme l'argent : le montant est recalcule
     * par le serveur (spec §31), le canal est « direct » et le client est
     * prevenu que son reglement a ete enregistre.
     */
    public function storePrestataire(Request $request, Commande $commande): RedirectResponse
    {
        // Seul le professionnel concerne peut encaisser le reglement de sa
        // commande, et seulement si elle est encore payable.
        $this->authorize('encaisser', [Paiement::class, $commande]);

        // Seul le moyen de paiement vient du navigateur, et uniquement s'il
        // appartient a la liste blanche serveur.
        $validated = $request->validate([
            'moyen_paiement' => ['nullable', Rule::in(Paiement::MOYENS_PAIEMENT)],
        ]);

        $moyen = $validated['moyen_paiement'] ?? 'especes';

        return DB::transaction(function () use ($commande, $moyen) {
            // La commande est relue sous verrou : deux encaissements
            // simultanes ne peuvent pas creer deux lignes de paiement.
            $commande = Commande::whereKey($commande->getKey())->lockForUpdate()->firstOrFail();

            if (! $commande->peutEtrePayee()) {
                return back()->with(
                    'error',
                    Libelle::message(
                        'commande_annulee_paiement',
                        [],
                        'Cette commande est annulée : aucun paiement ne peut être enregistré.'
                    )
                );
            }

            // Un paiement existant n'est jamais reecrit (ni son montant, ni
            // son statut, ni sa reference).
            if ($commande->paiement()->exists()) {
                return back()->with(
                    'error',
                    Libelle::message('paiement_deja_enregistre', [], 'Un paiement est déjà enregistré pour cette commande.')
                );
            }

            // Le taux de commission est fige sur la commande au moment de la
            // reservation et le montant est recalcule par le serveur : les
            // montants envoyes par le navigateur ne sont jamais pris en compte
            // (spec §31).
            $repartition = CommissionPlateforme::repartition($commande, Paiement::CANAL_DIRECT);

            Paiement::create([
                'commande_id' => $commande->id,
                'client_id' => $commande->client_id,
                'prestataire_id' => $commande->prestataire_id,
                'montant' => $repartition['montant'],
                'commission' => $repartition['commission'],
                'montant_net' => $repartition['montant_net'],
                'moyen_paiement' => $moyen,
                // L'argent est reste chez le professionnel : le canal est
                // « direct », aucun reversement n'est prepare.
                'canal' => Paiement::CANAL_DIRECT,
                // Le statut est decide par le serveur, jamais par le navigateur.
                'statut' => Paiement::STATUT_PAYE,
                // La reference est generee par le serveur.
                'reference' => $this->genererReference($commande),
            ]);

            // La commande passe en « confirmee » si elle etait encore en
            // attente : un statut deja avance n'est pas ecrase.
            if ($commande->statut === Commande::STATUT_EN_ATTENTE) {
                $commande->update(['statut' => Commande::STATUT_CONFIRMEE]);
            }

            // Le client est prevenu que son reglement a ete enregistre.
            if ($commande->client) {
                Notificateur::envoyer(
                    $commande->client,
                    new CashPaymentRecordedNotification(
                        prestataire: (string) ($commande->prestataire?->prestataireProfile?->nom_salon
                            ?? $commande->prestataire?->name
                            ?? 'Le salon'),
                        service: (string) $commande->nom_service,
                        montant: CurrencyFormatter::format((float) $repartition['montant']),
                        url: route('client.paiements'),
                    ),
                );
            }

            return back()->with(
                'success',
                Libelle::message(
                    'paiement_especes_enregistre',
                    [
                        'id' => $commande->id,
                        'montant' => CurrencyFormatter::format((float) $repartition['montant']),
                    ],
                    'Le règlement de '.CurrencyFormatter::format((float) $repartition['montant']).' a été enregistré pour la commande #'.$commande->id.'.'
                )
            );
        });
    }

    /**
     * Reference de paiement generee par le serveur.
     */
    private function genererReference(Commande $commande): string
    {
        return 'KC-'.str_pad((string) $commande->id, 6, '0', STR_PAD_LEFT).'-'.strtoupper(Str::random(8));
    }
}
