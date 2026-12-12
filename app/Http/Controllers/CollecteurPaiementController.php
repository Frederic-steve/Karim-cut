<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Virement;
use App\Notifications\CollecteurPaiementNotification;
use App\Notifications\ReversementEnAttenteNotification;
use App\Support\CollecteurPlateforme;
use App\Support\CommissionPlateforme;
use App\Support\CurrencyFormatter;
use App\Support\Libelle;
use App\Support\Notificateur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Paiement d'un client via le numero collecteur de la plateforme.
 *
 * Le client transfere lui-meme le montant sur le numero Orange Money ou
 * MTN MoMo de la plateforme, puis declare son reglement ici avec la
 * reference de sa transaction operateur.
 *
 * La plateforme preleve automatiquement sa commission (taux fige sur la
 * commande) et prepare le reversement du net vers le compte Mobile Money
 * du professionnel. Les API marchandes MTN / Orange Money n'etant pas
 * connectees, l'execution du virement reste manuelle et tracote.
 */
class CollecteurPaiementController extends Controller
{
    /**
     * Page de reglement d'une commande via le collecteur.
     *
     * Redirige vers les paiements du client si la commande est deja
     * reglee, ou vers ses commandes si elle n'est plus payable.
     */
    public function create(Commande $commande): Response|RedirectResponse
    {
        // Seul le client de la commande peut la regler, et seulement si elle
        // est encore payable et sans paiement deja pose.
        abort_unless($commande->client_id === Auth::id(), 403);

        if ($commande->paiement()->exists()) {
            return redirect()
                ->route('client.paiements')
                ->with(
                    'error',
                    Libelle::message('paiement_deja_enregistre', [], 'Un paiement est déjà enregistré pour cette commande.')
                );
        }

        if (! $commande->peutEtrePayee()) {
            return redirect()
                ->route('client.commandes')
                ->with('error', Libelle::message('commande_non_payable', [], 'Cette commande n’est plus payable.'));
        }

        // L'argent transite par le numero de la plateforme : c'est le seul
        // canal ou la plateforme preleve sa commission (spec §19).
        $repartition = CommissionPlateforme::repartition($commande, Paiement::CANAL_COLLECTEUR);

        return Inertia::render('Client/Paiement', [
            'commande' => [
                'id' => $commande->id,
                'prestataire' => $commande->prestataire?->prestataireProfile?->nom_salon
                    ?? $commande->prestataire?->name
                    ?? 'Prestataire',
                'service' => $commande->nom_service ?? 'Service',
                'date' => Libelle::dateHeure($commande->date_rendez_vous),
            ],
            'montant' => CurrencyFormatter::format($repartition['montant']),
            'commission' => CurrencyFormatter::format($repartition['commission']),
            'taux_commission' => $repartition['taux'],
            'montant_net' => CurrencyFormatter::format($repartition['montant_net']),
            // Canaux de collecte reellement configures : sans numero, le
            // canal n'est pas propose.
            'canaux' => CollecteurPlateforme::canaux(),
        ]);
    }

    /**
     * Enregistre le reglement declare par le client via le collecteur.
     */
    public function store(Request $request, Commande $commande): RedirectResponse
    {
        abort_unless($commande->client_id === Auth::id(), 403);

        $canaux = CollecteurPlateforme::canaux();

        if ($canaux === []) {
            return back()->with(
                'error',
                Libelle::message(
                    'paiement_collecteur_indisponible',
                    [],
                    'Le paiement par le numéro de la plateforme n’est pas encore disponible.'
                )
            );
        }

        $validated = $request->validate([
            // Seul un canal dont le numero de collecte est configure est
            // accepte : le client ne peut pas choisir un canal arbitraire.
            'canal' => ['required', Rule::in(array_column($canaux, 'value'))],
            // Reference de la transaction chez l'operateur : elle permet de
            // rapprocher le reglement du releve du compte collecteur.
            'reference_transaction' => ['required', 'string', 'min:4', 'max:120'],
            'confirmation' => ['accepted'],
        ], [
            'canal.in' => 'Choisissez un moyen de paiement proposé par la plateforme.',
            'reference_transaction.required' => 'Indiquez la référence de votre transaction Mobile Money.',
            'confirmation.accepted' => 'Vous devez confirmer avoir effectué le transfert.',
        ]);

        return DB::transaction(function () use ($commande, $validated) {
            // La commande est relue sous verrou : deux declarations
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

            if ($commande->paiement()->exists()) {
                return back()->with(
                    'error',
                    Libelle::message('paiement_deja_enregistre', [], 'Un paiement est déjà enregistré pour cette commande.')
                );
            }

            // Commission prelevee automatiquement sur le montant de la
            // commande (taux fige au moment de la reservation).
            $repartition = CommissionPlateforme::repartition($commande, Paiement::CANAL_COLLECTEUR);

            $paiement = Paiement::create([
                'commande_id' => $commande->id,
                'client_id' => $commande->client_id,
                'prestataire_id' => $commande->prestataire_id,
                'montant' => $repartition['montant'],
                'commission' => $repartition['commission'],
                'montant_net' => $repartition['montant_net'],
                'moyen_paiement' => $validated['canal'],
                'canal' => Paiement::CANAL_COLLECTEUR,
                // Le statut est decide par le serveur, jamais par le navigateur.
                'statut' => Paiement::STATUT_PAYE,
                // Les references sont generees par le serveur.
                'reference' => $this->genererReference($commande),
                'reference_transaction' => $validated['reference_transaction'],
            ]);

            // Le reversement du net est prepare immediatement : montant,
            // commission prelevee et compte Mobile Money du professionnel.
            Virement::create([
                'paiement_id' => $paiement->id,
                'prestataire_id' => $commande->prestataire_id,
                'montant' => $repartition['montant_net'],
                'commission' => $repartition['commission'],
                'numero_destinataire' => CollecteurPlateforme::destination($commande->prestataire),
                'statut' => Virement::STATUT_A_VIRER,
                'reference' => CollecteurPlateforme::referenceTransfert($commande),
            ]);

            if ($commande->statut === Commande::STATUT_EN_ATTENTE) {
                $commande->update(['statut' => Commande::STATUT_CONFIRMEE]);
            }

            // Le professionnel est prevenu que son net est a virer.
            Notificateur::envoyer(
                $commande->prestataire,
                new ReversementEnAttenteNotification(
                    clientName: (string) ($commande->client?->name ?? 'Un client'),
                    service: (string) $commande->nom_service,
                    montantNet: CurrencyFormatter::format($repartition['montant_net']),
                    url: route('prestataire.paiements'),
                ),
            );

            // L'administration doit executer le virement depuis le compte
            // collecteur : elle est prevenue de la file « a virer ».
            Notificateur::envoyerAuxSuperAdmins(
                new CollecteurPaiementNotification(
                    clientName: (string) ($commande->client?->name ?? 'Un client'),
                    prestataire: (string) ($commande->prestataire?->prestataireProfile?->nom_salon
                        ?? $commande->prestataire?->name
                        ?? 'Prestataire'),
                    montant: CurrencyFormatter::format($repartition['montant']),
                    montantNet: CurrencyFormatter::format($repartition['montant_net']),
                    url: route('super-admin.reversements'),
                ),
            );

            return redirect()
                ->route('client.paiements')
                ->with(
                    'success',
                    Libelle::message(
                        'paiement_client_enregistre',
                        [],
                        'Votre paiement a bien été enregistré. Le reversement du professionnel est en cours.'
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
