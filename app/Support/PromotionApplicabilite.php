<?php

namespace App\Support;

use App\Models\Commande;
use App\Models\Promotion;
use App\Models\PromotionUsage;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Regles d'application des promotions (spec §26, §31).
 *
 * Toute la logique de remise vit ici, cote serveur. Le navigateur ne fournit
 * qu'un identifiant de promotion (ou un code) : le montant de la remise, les
 * conditions d'eligibilite et les plafonds sont recalcules ici, a partir des
 * donnees reelles de la reservation (spec §31).
 *
 * Les sept mecanismes du cahier des charges sont traduits ainsi :
 *
 *  - `reduction_pourcentage` : X % de remise sur le prix de la prestation ;
 *  - `reduction_fixe` : X francs CFA de remise sur le prix de la prestation ;
 *  - `prestation_offerte` : la prestation visee est offerte, la remise vaut
 *    son prix ;
 *  - `promotion_periode` : la remise s'applique dans la fenetre de validite ;
 *  - `offre_nouveau_client` : la remise s'applique a la premiere reservation
 *    du client chez ce professionnel ;
 *  - `offre_anniversaire` : la remise s'applique le jour anniversaire de la
 *    premiere reservation du client chez ce professionnel ;
 *  - `offre_heures_creuses` : la remise s'applique aux jours declares, sur
 *    la plage horaire de l'offre.
 */
final class PromotionApplicabilite
{
    /**
     * Raisons de refus, utilisees pour expliquer au client pourquoi une
     * promotion ne s'applique pas.
     */
    public const RAISON_INACTIVE = 'inactive';

    public const RAISON_SERVICE = 'service';

    public const RAISON_PERIODE = 'periode';

    public const RAISON_NOUVEAU_CLIENT = 'nouveau_client';

    public const RAISON_ANNIVERSAIRE = 'anniversaire';

    public const RAISON_HEURES_CREUSES = 'heures_creuses';

    public const RAISON_PLAFOND = 'plafond';

    public const RAISON_PLAFOND_CLIENT = 'plafond_client';

    /**
     * Statuts de commande qui comptent comme une reservation reellement faite.
     *
     * Une commande annulee ou refusee n'est pas une visite : elle ne compte
     * ni pour l'offre nouveau client, ni pour l'anniversaire.
     *
     * @var list<string>
     */
    private const STATUTS_VISITE = [
        Commande::STATUT_EN_ATTENTE,
        Commande::STATUT_CONFIRMEE,
        Commande::STATUT_TERMINEE,
        Commande::STATUT_NO_SHOW,
    ];

    /**
     * La promotion s'applique-t-elle a cette reservation ?
     *
     * @param  Service|null  $service  prestation retenue, null tant que le
     *                                 client n'en a pas choisi une
     * @param  int  $montant  prix de la prestation retenue, en francs CFA
     * @return array{applicable: bool, remise: int, raison: ?string}
     */
    public static function evaluer(
        Promotion $promotion,
        User $client,
        User $prestataire,
        ?Service $service,
        CarbonInterface $date,
        int $montant,
    ): array {
        // Une promotion desactivee ne s'applique plus, meme si toutes les
        // autres conditions sont remplies.
        if (! $promotion->estActive()) {
            return self::refus(self::RAISON_INACTIVE);
        }

        // La promotion doit bien etre celle de ce professionnel.
        if ((int) $promotion->prestataire_id !== (int) $prestataire->id) {
            return self::refus(self::RAISON_SERVICE);
        }

        // Une promotion ciblee vise une prestation precise.
        if ($service !== null
            && $promotion->service_id !== null
            && (int) $promotion->service_id !== (int) $service->id) {
            return self::refus(self::RAISON_SERVICE);
        }

        // Plafonds d'utilisation.
        if (! self::plafondsRespectes($promotion, $client)) {
            return self::refus(self::RAISON_PLAFOND);
        }

        switch ($promotion->type) {
            case Promotion::TYPE_PROMOTION_PERIODE:
                if (! self::dansPeriode($promotion, $date)) {
                    return self::refus(self::RAISON_PERIODE);
                }
                break;

            case Promotion::TYPE_OFFRE_NOUVEAU_CLIENT:
                if (self::nbVisites($client, $prestataire) > 0) {
                    return self::refus(self::RAISON_NOUVEAU_CLIENT);
                }
                break;

            case Promotion::TYPE_OFFRE_ANNIVERSAIRE:
                if (! self::estAnniversaire($client, $prestataire, $date)) {
                    return self::refus(self::RAISON_ANNIVERSAIRE);
                }
                break;

            case Promotion::TYPE_OFFRE_HEURES_CREUSES:
                if (! self::dansHeuresCreuses($promotion, $prestataire, $date)) {
                    return self::refus(self::RAISON_HEURES_CREUSES);
                }
                break;
        }

        // Sans prestation choisie, la remise ne peut pas etre chiffree : les
        // conditions sont verifiees, le montant reste a determiner.
        if ($service === null) {
            return ['applicable' => true, 'remise' => 0, 'raison' => null];
        }

        $remise = self::calculerRemise($promotion, $montant);

        if ($remise <= 0) {
            return self::refus(self::RAISON_SERVICE);
        }

        return ['applicable' => true, 'remise' => $remise, 'raison' => null];
    }

    /**
     * Conditions d'une promotion verifiees sans prestation retenue.
     *
     * La remise est nulle : elle depend du prix de la prestation, qui n'est
     * pas encore connu.
     *
     * @return array{applicable: bool, remise: int, raison: ?string}
     */
    public static function evaluerSansService(
        Promotion $promotion,
        User $client,
        User $prestataire,
        CarbonInterface $date,
    ): array {
        return self::evaluer($promotion, $client, $prestataire, null, $date, 0);
    }

    /**
     * Remise accordee par une promotion, en francs CFA.
     *
     * La remise ne peut pas depasser le prix de la prestation : les frais de
     * deplacement, eux, ne sont pas remises.
     */
    public static function calculerRemise(Promotion $promotion, int $montant): int
    {
        if ($montant <= 0) {
            return 0;
        }

        // La prestation offerte vaut son prix entier.
        if ($promotion->type === Promotion::TYPE_PRESTATION_OFFERTE) {
            return $montant;
        }

        $valeur = (float) $promotion->valeur;

        $remise = $promotion->unite_valeur === Promotion::UNITE_MONTANT
            ? (int) round($valeur)
            : (int) round($montant * ($valeur / 100));

        return max(0, min($remise, $montant));
    }

    /**
     * Promotions du professionnel, avec la remise reelle pour la
     * reservation envisagee.
     *
     * La liste sert a l'affichage cote client : chaque promotion est
     * evaluee avec les memes regles que celles appliquees au moment de la
     * reservation, donc sans montant invente.
     *
     * @param  Service|null  $service  prestation retenue, null tant que le
     *                                 client n'en a pas choisi une
     * @return list<array{id: int, code: ?string, titre: string, description: ?string, type: string, applicable: bool, remise: int, raison: ?string}>
     */
    public static function candidats(
        User $prestataire,
        User $client,
        ?Service $service,
        CarbonInterface $date,
        int $montant,
    ): array {
        return Promotion::query()
            ->where('prestataire_id', $prestataire->id)
            ->where('actif', true)
            ->orderBy('titre')
            ->get()
            ->map(function (Promotion $promotion) use ($client, $prestataire, $service, $date, $montant) {
                $evaluation = self::evaluer($promotion, $client, $prestataire, $service, $date, $montant);

                return [
                    'id' => (int) $promotion->id,
                    'code' => $promotion->code,
                    'titre' => $promotion->titre,
                    'description' => $promotion->description,
                    'type' => $promotion->type,
                    'applicable' => $evaluation['applicable'],
                    'remise' => $evaluation['remise'],
                    'raison' => $evaluation['raison'],
                ];
            })
            ->all();
    }

    /**
     * Promotions du professionnel, sans evaluation.
     *
     * @return Collection<int, Promotion>
     */
    public static function duProfessionnel(User $prestataire, bool $activesSeulement = true): Collection
    {
        return Promotion::query()
            ->where('prestataire_id', $prestataire->id)
            ->when($activesSeulement, fn ($query) => $query->where('actif', true))
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Nombre d'usages deja enregistres pour cette promotion.
     */
    public static function nbUsages(Promotion $promotion): int
    {
        return PromotionUsage::where('promotion_id', $promotion->id)->count();
    }

    /**
     * Nombre de clients distincts ayant utilise cette promotion.
     */
    public static function nbClients(Promotion $promotion): int
    {
        return PromotionUsage::where('promotion_id', $promotion->id)
            ->distinct()
            ->count('client_id');
    }

    /**
     * Nombre d'utilisations de toutes les promotions d'un professionnel.
     */
    public static function nbUsagesPour(User $prestataire): int
    {
        return PromotionUsage::query()
            ->whereIn('promotion_id', Promotion::query()
                ->where('prestataire_id', $prestataire->id)
                ->select('id'))
            ->count();
    }

    /**
     * Remise totale accordee par toutes les promotions d'un professionnel.
     *
     * La valeur vient des traces d'utilisation : elle ne represente que ce
     * qui a reellement ete accorde.
     */
    public static function remiseAccordee(User $prestataire): int
    {
        return (int) PromotionUsage::query()
            ->whereIn('promotion_id', Promotion::query()
                ->where('prestataire_id', $prestataire->id)
                ->select('id'))
            ->sum('remise');
    }

    /**
     * Remise totale accordee par une promotion.
     */
    public static function remiseAccordeePromo(Promotion $promotion): int
    {
        return (int) PromotionUsage::where('promotion_id', $promotion->id)->sum('remise');
    }

    /**
     * Nombre d'usages de cette promotion par ce client.
     */
    public static function nbUsagesClient(Promotion $promotion, User $client): int
    {
        return PromotionUsage::where('promotion_id', $promotion->id)
            ->where('client_id', $client->id)
            ->count();
    }

    /**
     * Refus structure.
     *
     * @return array{applicable: bool, remise: int, raison: ?string}
     */
    private static function refus(string $raison): array
    {
        return ['applicable' => false, 'remise' => 0, 'raison' => $raison];
    }

    /**
     * Les plafonds d'utilisation sont-ils respectes ?
     */
    private static function plafondsRespectes(Promotion $promotion, User $client): bool
    {
        if ($promotion->max_utilisations !== null
            && self::nbUsages($promotion) >= (int) $promotion->max_utilisations) {
            return false;
        }

        if ($promotion->max_utilisations_par_client !== null
            && self::nbUsagesClient($promotion, $client) >= (int) $promotion->max_utilisations_par_client) {
            return false;
        }

        return true;
    }

    /**
     * La date est-elle dans la fenetre de validite de la promotion ?
     */
    private static function dansPeriode(Promotion $promotion, CarbonInterface $date): bool
    {
        $jour = $date->copy()->startOfDay();

        if ($promotion->date_debut !== null && $jour->lt($promotion->date_debut->copy()->startOfDay())) {
            return false;
        }

        if ($promotion->date_fin !== null && $jour->gt($promotion->date_fin->copy()->endOfDay())) {
            return false;
        }

        return true;
    }

    /**
     * Nombre de reservations reellement faites par ce client chez ce
     * professionnel.
     */
    private static function nbVisites(User $client, User $prestataire): int
    {
        return Commande::query()
            ->where('client_id', $client->id)
            ->where('prestataire_id', $prestataire->id)
            ->whereIn('statut', self::STATUTS_VISITE)
            ->count();
    }

    /**
     * La date est-elle l'anniversaire de la premiere reservation du client
     * chez ce professionnel ?
     *
     * La base ne contient pas de date de naissance : l'anniversaire est donc
     * celui de la premiere visite. La comparaison porte sur le mois et le
     * jour, pas sur l'annee.
     */
    private static function estAnniversaire(User $client, User $prestataire, CarbonInterface $date): bool
    {
        $premiere = Commande::query()
            ->where('client_id', $client->id)
            ->where('prestataire_id', $prestataire->id)
            ->whereIn('statut', self::STATUTS_VISITE)
            ->orderBy('date_rendez_vous')
            ->orderBy('id')
            ->first();

        if ($premiere === null || $premiere->date_rendez_vous === null) {
            return false;
        }

        return $premiere->date_rendez_vous->month === $date->month
            && $premiere->date_rendez_vous->day === $date->day;
    }

    /**
     * La reservation tombe-t-elle sur les heures creuses de l'offre ?
     *
     * Le formulaire de reservation ne demande qu'une date : le rendez-vous est
     * place a l'heure d'ouverture du professionnel pour ce jour. L'offre est
     * donc valable quand la plage horaire annoncee croise la plage d'ouverture
     * du salon ce jour-la, et quand le jour fait partie des jours declares.
     */
    private static function dansHeuresCreuses(Promotion $promotion, User $prestataire, CarbonInterface $date): bool
    {
        $jours = is_array($promotion->jours) ? $promotion->jours : [];

        if ($jours !== [] && ! in_array(ReservationPlanning::jourSemaine($date), array_map('intval', $jours), true)) {
            return false;
        }

        if ($promotion->heure_debut === null || $promotion->heure_fin === null) {
            // Sans plage horaire declaree, seuls les jours comptent.
            return true;
        }

        $fenetre = ReservationPlanning::fenetre($prestataire, $date);

        if ($fenetre === null) {
            // Le salon n'ouvre pas ce jour-la : l'offre heures creuses ne
            // peut pas etre honoree.
            return false;
        }

        $debut = self::minutes($promotion->heure_debut);
        $fin = self::minutes($promotion->heure_fin);

        if ($debut === null || $fin === null || $fin <= $debut) {
            return false;
        }

        // Les deux plages doivent se recouvrir.
        return $debut < $fenetre['fin'] && $fenetre['debut'] < $fin;
    }

    /**
     * Heure « HH:MM » exprimee en minutes depuis minuit.
     */
    private static function minutes(?string $heure): ?int
    {
        if (! is_string($heure) || ! preg_match('/^(\d{1,2}):(\d{2})/', $heure, $captures)) {
            return null;
        }

        return ((int) $captures[1] * 60) + (int) $captures[2];
    }
}
