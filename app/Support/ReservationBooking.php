<?php

namespace App\Support;

use App\Models\Commande;
use App\Models\Promotion;
use App\Models\PromotionUsage;
use App\Models\Service;
use App\Models\ServiceVariant;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creation et reprogrammation d'une reservation.
 *
 * Regroupe les regles qui doivent s'appliquer **de la meme facon** a une
 * nouvelle reservation et a une reprogrammation :
 *
 *  - le jour demande doit etre ouvert par le professionnel (planning) ;
 *  - il doit rester de la place dans la journee (pas de chevauchement) ;
 *  - le montant et la commission sont calcules par le serveur ;
 *  - la commission est figee sur la commande.
 *
 * L'ecriture est faite dans une transaction et la fiche du professionnel est
 * verrouillee : deux reservations simultanees sur la meme journee ne peuvent
 * pas passer toutes les deux.
 */
final class ReservationBooking
{
    /**
     * Reserve une prestation pour un client.
     *
     * @param  array{adresse_rendez_vous?: ?string, frais_deplacement?: int, employee_id?: ?int, service_variant_id?: ?int, promotion_id?: ?int, promotion_code?: ?string}  $options
     */
    public static function reserver(
        User $client,
        User $prestataire,
        Service $service,
        string $dateRendezVous,
        array $options = [],
    ): Commande {
        // Variante retenue (spec §7) : elle appartient a la prestation et
        // doit etre active. Le prix et la duree retenus sont ceux de la
        // variante ; le navigateur ne peut pas les fixer.
        $variante = null;
        if (! empty($options['service_variant_id'])) {
            $variante = ServiceVariant::query()
                ->where('service_id', $service->id)
                ->where('actif', true)
                ->find((int) $options['service_variant_id']);

            if (! $variante) {
                throw ValidationException::withMessages([
                    'service_variant_id' => 'Cette variante n’est plus disponible. Choisissez une autre option.',
                ]);
            }
        }

        $duree = max(1, (int) ($variante?->duree_minutes ?? $service->duree_minutes));
        $frais = (int) ($options['frais_deplacement'] ?? 0);
        $montant = (int) round((float) ($variante?->prix ?? $service->prix));
        // Employe du salon charge de la prestation (spec §8) : facultatif, un
        // salon sans employe designe continue de fonctionner.
        $employeeId = isset($options['employee_id']) ? (int) $options['employee_id'] : null;

        // Promotion eventuellement demandee par le client (spec §26). Elle
        // n'est pas creditee telle quelle : le serveur la retrouve chez ce
        // professionnel et recalcule la remise.
        $promotion = self::trouverPromotion($prestataire, $options);

        return DB::transaction(function () use ($client, $prestataire, $service, $dateRendezVous, $options, $duree, $frais, $montant, $employeeId, $variante, $promotion) {
            self::verrouiller($prestataire);

            $date = self::dateRendezVous($prestataire, $dateRendezVous);

            self::verifierJourOuvert($prestataire, $date);
            self::verifierPlaceDisponible($prestataire, $date, $duree, null, $employeeId);

            // La remise est recalculee ici, a partir des conditions reelles de
            // la reservation (spec §31) : le navigateur ne fournit qu'un
            // identifiant de promotion.
            $remise = 0;

            if ($promotion !== null) {
                $evaluation = PromotionApplicabilite::evaluer(
                    $promotion,
                    $client,
                    $prestataire,
                    $service,
                    $date,
                    $montant,
                );

                if (! $evaluation['applicable']) {
                    throw ValidationException::withMessages([
                        'promotion_id' => self::messagePromotionRefusee($evaluation['raison']),
                    ]);
                }

                $remise = $evaluation['remise'];
            }

            $montantTotal = max(0, $montant + $frais - $remise);

            // Le taux de commission est fige sur la commande : un changement
            // ulterieur du taux global ne reecrit pas l'historique.
            $taux = Setting::numericFor('commission_plateforme', 5.0);
            $commission = (int) round($montantTotal * ($taux / 100));

            $commande = Commande::create([
                'client_id' => $client->id,
                'prestataire_id' => $prestataire->id,
                'employee_id' => $employeeId,
                'service_id' => $service->id,
                'service_variant_id' => $variante?->id,
                'nom_service' => $service->nom_service,
                'nom_variante' => $variante?->nom,
                'duree_minutes' => $duree,
                'lieu_prestation' => $service->type_service,
                'adresse_rendez_vous' => $options['adresse_rendez_vous'] ?? null,
                'montant' => $montant,
                'frais_deplacement' => $frais,
                'montant_total' => $montantTotal,
                'promotion_id' => $promotion?->id,
                'remise' => $remise,
                'commission_plateforme' => $commission,
                'taux_commission' => $taux,
                'date_rendez_vous' => $date,
                'statut' => Commande::STATUT_EN_ATTENTE,
            ]);

            // Trace d'utilisation : c'est ce tableau qui permet de verifier
            // les plafonds d'utilisation de la promotion.
            if ($promotion !== null) {
                PromotionUsage::create([
                    'promotion_id' => $promotion->id,
                    'commande_id' => $commande->id,
                    'client_id' => $client->id,
                    'remise' => $remise,
                ]);
            }

            return $commande;
        });
    }

    /**
     * Retrouve la promotion demandee par le client chez ce professionnel.
     *
     * Le client peut designer la promotion par son identifiant ou par son
     * code : dans les deux cas, seule une promotion de ce professionnel est
     * retenue. Une promotion inconnue est refusee.
     */
    private static function trouverPromotion(User $prestataire, array $options): ?Promotion
    {
        $code = trim((string) ($options['promotion_code'] ?? ''));

        if ($code !== '') {
            $promotion = Promotion::query()
                ->where('prestataire_id', $prestataire->id)
                ->whereRaw('UPPER(code) = ?', [mb_strtoupper($code)])
                ->first();

            if ($promotion === null) {
                throw ValidationException::withMessages([
                    'promotion_id' => 'Ce code promotion est inconnu ou n’est plus valable.',
                ]);
            }

            return $promotion;
        }

        $id = $options['promotion_id'] ?? null;

        if (blank($id)) {
            return null;
        }

        $promotion = Promotion::query()
            ->where('prestataire_id', $prestataire->id)
            ->find((int) $id);

        if ($promotion === null) {
            throw ValidationException::withMessages([
                'promotion_id' => 'Cette promotion n’est pas proposée par ce professionnel.',
            ]);
        }

        return $promotion;
    }

    /**
     * Message explique au client pourquoi la promotion n'a pas ete appliquee.
     */
    private static function messagePromotionRefusee(?string $raison): string
    {
        return match ($raison) {
            PromotionApplicabilite::RAISON_SERVICE => 'Cette promotion ne s’applique pas à la prestation choisie.',
            PromotionApplicabilite::RAISON_PERIODE => 'Cette promotion n’est valable que sur une période limitée.',
            PromotionApplicabilite::RAISON_NOUVEAU_CLIENT => 'Cette promotion est réservée à la première réservation.',
            PromotionApplicabilite::RAISON_ANNIVERSAIRE => 'Cette promotion s’applique uniquement le jour anniversaire de votre première visite.',
            PromotionApplicabilite::RAISON_HEURES_CREUSES => 'Cette promotion s’applique uniquement aux jours et heures indiqués.',
            PromotionApplicabilite::RAISON_PLAFOND => 'Cette promotion a atteint son nombre maximal d’utilisations.',
            PromotionApplicabilite::RAISON_PLAFOND_CLIENT => 'Vous avez déjà utilisé cette promotion le nombre de fois autorisé.',
            default => 'Cette promotion n’est plus applicable.',
        };
    }

    /**
     * Reprogramme une reservation existante.
     *
     * La commande conserve son montant, sa commission figee et sa duree :
     * seule la date change.
     */
    public static function reprogrammer(Commande $commande, string $dateRendezVous): Commande
    {
        $duree = (int) ($commande->duree_minutes ?? 0);

        return DB::transaction(function () use ($commande, $dateRendezVous, $duree) {
            $prestataire = $commande->prestataire;

            self::verrouiller($prestataire);

            $date = self::dateRendezVous($prestataire, $dateRendezVous);

            self::verifierJourOuvert($prestataire, $date);
            self::verifierPlaceDisponible($prestataire, $date, $duree, $commande->id);

            $commande->update(['date_rendez_vous' => $date]);

            return $commande->refresh();
        });
    }

    /**
     * Verrouille la fiche du professionnel.
     *
     * On verrouille la ligne du professionnel (qui existe toujours) plutot
     * que ses commandes : verrouiller des commandes inexistantes ne
     * serialiserait rien, et deux reservations simultanees passeraient.
     */
    private static function verrouiller(User $prestataire): void
    {
        User::whereKey($prestataire->getKey())->lockForUpdate()->first();
    }

    /**
     * Le professionnel ouvre-t-il ce jour-la ?
     */
    private static function verifierJourOuvert(User $prestataire, CarbonInterface $date): void
    {
        if (ReservationPlanning::jourOuvert($prestataire, $date)) {
            return;
        }

        throw ValidationException::withMessages([
            'date_rendez_vous' => 'Ce professionnel n’est pas disponible ce jour-là. Choisissez une autre date.',
        ]);
    }

    /**
     * Reste-t-il de la place dans la journee ?
     */
    private static function verifierPlaceDisponible(
        User $prestataire,
        CarbonInterface $date,
        int $dureeMinutes,
        ?int $commandeIgnoree = null,
        ?int $employeeId = null,
    ): void {
        if (ReservationPlanning::placeDisponible($prestataire, $date, $dureeMinutes, $commandeIgnoree, $employeeId)) {
            return;
        }

        throw ValidationException::withMessages([
            'date_rendez_vous' => 'Ce créneau est déjà complet. Choisissez une autre date.',
        ]);
    }

    /**
     * Date de rendez-vous, posee a l'heure d'ouverture du professionnel.
     *
     * Le formulaire ne demande qu'une date : le rendez-vous est place au
     * debut de la fenetre d'ouverture du jour, ce qui rend l'heure affichee
     * coherent avec le planning. Sans planning configure, le rendez-vous est
     * pose a 09 h.
     */
    private static function dateRendezVous(User $prestataire, string $dateRendezVous): CarbonInterface
    {
        $date = Carbon::parse($dateRendezVous)->startOfDay();
        $fenetre = ReservationPlanning::fenetre($prestataire, $date);

        if ($fenetre === null) {
            return $date->setTime(9, 0);
        }

        return $date->setTime(intdiv($fenetre['debut'], 60), $fenetre['debut'] % 60);
    }
}
