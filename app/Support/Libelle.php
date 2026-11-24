<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Libelles metier partages par le backend et le frontend.
 *
 * Les libelles d'etat (statuts, metiers, moyens de paiement) sont lus dans
 * le dictionnaire `lang/{fr,en}/ui.php` : le meme fichier alimente les
 * reponses Inertia et le rendu PHP. La langue active est celle posee par le
 * middleware `SetLocale` ; en console (taches de fond, notifications) c'est
 * la langue par defaut de l'application (`fr`).
 *
 * Les valeurs francaises sont identiques a celles de la version precedente :
 * les libelles ont ete deplaces, pas reecrits.
 */
class Libelle
{
    /**
     * Libelle lisible d'un statut de validation de fiche professionnelle.
     */
    public static function statutValidation(?string $statut): string
    {
        return match ($statut) {
            'valide' => self::t('ui.status.validation.valide', 'Validé'),
            'refuse' => self::t('ui.status.validation.refuse', 'Refusé'),
            'en_attente' => self::t('ui.status.validation.en_attente', 'En attente'),
            default => self::t('ui.status.validation.non_renseigne', 'Non renseigné'),
        };
    }

    /**
     * Variante de badge associee a un statut de validation.
     */
    public static function statutValidationVariant(?string $statut): string
    {
        return match ($statut) {
            'valide' => 'emerald',
            'refuse' => 'rose',
            'en_attente' => 'amber',
            default => 'stone',
        };
    }

    /**
     * Libelle lisible du metier d'un professionnel.
     */
    public static function typeProfessionnel(?string $type): string
    {
        return match ($type) {
            'coiffeur' => self::t('ui.type_professionnel.coiffeur', 'Coiffeur'),
            'coiffeuse' => self::t('ui.type_professionnel.coiffeuse', 'Coiffeuse'),
            'barbier' => self::t('ui.type_professionnel.barbier', 'Barbier'),
            'salon_beaute' => self::t('ui.type_professionnel.salon_beaute', 'Salon de beauté'),
            default => self::t('ui.type_professionnel.default', 'Professionnel'),
        };
    }

    /**
     * Libelle lisible d'un statut de commande.
     */
    public static function statutCommande(?string $statut): string
    {
        return match ($statut) {
            'en_attente' => self::t('ui.status.commande.en_attente', 'En attente'),
            'confirmee' => self::t('ui.status.commande.confirmee', 'Confirmée'),
            'refusee' => self::t('ui.status.commande.refusee', 'Refusée'),
            'terminee' => self::t('ui.status.commande.terminee', 'Terminée'),
            'no_show' => self::t('ui.status.commande.no_show', 'Client absent'),
            'annulee' => self::t('ui.status.commande.annulee', 'Annulée'),
            default => self::t('ui.status.commande.en_attente', 'En attente'),
        };
    }

    /**
     * Variante de badge associee a un statut de commande.
     */
    public static function statutCommandeVariant(?string $statut): string
    {
        return match ($statut) {
            'en_attente' => 'amber',
            'confirmee' => 'emerald',
            'refusee' => 'rose',
            'terminee' => 'stone',
            'no_show' => 'rose',
            'annulee' => 'stone',
            default => 'stone',
        };
    }

    /**
     * Libelle lisible d'un moyen de paiement.
     */
    public static function moyenPaiement(?string $moyen): string
    {
        return match ($moyen) {
            'mobile_money' => self::t('ui.moyen_paiement.mobile_money', 'Mobile Money'),
            'orange_money' => self::t('ui.moyen_paiement.orange_money', 'Orange Money'),
            'mtn_momo' => self::t('ui.moyen_paiement.mtn_momo', 'MTN MoMo'),
            'cash', 'especes' => self::t('ui.moyen_paiement.cash', 'Espèces'),
            'virement' => self::t('ui.moyen_paiement.virement', 'Virement bancaire'),
            'carte' => self::t('ui.moyen_paiement.carte', 'Carte bancaire'),
            default => self::t('ui.moyen_paiement.default', 'Mobile Money'),
        };
    }

    /**
     * Libelle lisible d'un statut de reversement.
     */
    public static function statutVirement(?string $statut): string
    {
        return match ($statut) {
            'a_virer' => self::t('ui.status.virement.a_virer', 'À virer'),
            'vire' => self::t('ui.status.virement.vire', 'Viré'),
            default => self::t('ui.status.virement.a_virer', 'À virer'),
        };
    }

    /**
     * Variante de badge associee a un statut de reversement.
     */
    public static function statutVirementVariant(?string $statut): string
    {
        return match ($statut) {
            'a_virer' => 'amber',
            'vire' => 'emerald',
            default => 'stone',
        };
    }

    /**
     * Libelle lisible du statut d'un abonnement.
     */
    public static function statutAbonnement(?string $statut): string
    {
        return match ($statut) {
            'actif' => self::libelle('actif', 'Actif'),
            'en_attente' => self::libelle('en_attente_validation', 'En attente de validation'),
            'refuse' => self::libelle('refuse', 'Refusé'),
            'expire' => self::libelle('expire', 'Expiré'),
            default => $statut ?? '',
        };
    }

    /**
     * Libelle lisible du canal de collecte d'un paiement.
     */
    public static function canalPaiement(?string $canal): string
    {
        return match ($canal) {
            'collecteur' => self::t('ui.status.canal.collecteur', 'Via la plateforme'),
            default => self::t('ui.status.canal.direct', 'Direct'),
        };
    }

    /**
     * Libelle d'interface produit par le serveur (statistiques, tendances).
     *
     * Ces libelles sont lus dans `lang/{fr,en}/ui.php` comme les statuts :
     * le serveur produit la chaine dans la langue active, la page l'affiche
     * telle quelle. Un repli francais garantit un affichage lisible meme si
     * la cle n'a pas encore ete traduite.
     */
    public static function libelle(string $cle, string $repli = ''): string
    {
        $valeur = trans('ui.libelles.'.$cle);

        if (is_string($valeur) && $valeur !== '') {
            return $valeur;
        }

        return $repli !== '' ? $repli : $cle;
    }

    /**
     * Jour de la semaine traduit (planning du professionnel).
     */
    public static function jour(int $numero): string
    {
        $jours = [
            1 => 'lundi',
            2 => 'mardi',
            3 => 'mercredi',
            4 => 'jeudi',
            5 => 'vendredi',
            6 => 'samedi',
            7 => 'dimanche',
        ];

        $cle = $jours[$numero] ?? 'lundi';

        return self::t('ui.jours.'.$cle, 'Lundi');
    }

    /**
     * Titre ou message d'une notification, traduit.
     *
     * Les notifications sont enregistrees en francais dans la base (langue
     * de la plateforme) et retraduites au moment de l'affichage, dans la
     * langue du lecteur : la reponse est ainsi toujours dans la langue du
     * lecteur, quelle que soit la langue de l'auteur de l'action.
     *
     * @param  array<string, string>  $params
     */
    public static function notif(string $cle, array $params = [], string $repli = '', ?string $locale = null): string
    {
        $key = 'ui.notif.'.$cle;
        $valeur = trans($key, $params, $locale);

        // Une cle absente du dictionnaire renvoie la cle elle-meme.
        if (! is_string($valeur) || $valeur === '' || $valeur === $key) {
            return $repli;
        }

        return $valeur;
    }

    /**
     * Titre ou message d'une notification, dans la langue de la plateforme.
     *
     * C'est la forme enregistree en base : elle garantit qu'une notification
     * reste lisible meme si son dictionnaire evolue.
     *
     * @param  array<string, string>  $params
     */
    public static function notifFr(string $cle, array $params = [], string $repli = ''): string
    {
        return self::notif($cle, $params, $repli, 'fr');
    }

    /**
     * Message de confirmation ou d'erreur, traduit.
     *
     * Les messages renvoyes a l'utilisateur (flash `success` / `error`) sont
     * lus dans `lang/{fr,en}/ui.php` : ils sont donc dans la langue active.
     * Le repli francais garantit un message lisible meme si la cle n'a pas
     * encore ete traduite.
     *
     * @param  array<string, string>  $params
     */
    public static function message(string $cle, array $params = [], string $repli = ''): string
    {
        $key = 'ui.messages.'.$cle;
        $valeur = trans($key, $params);

        // Une cle absente du dictionnaire renvoie la cle elle-meme.
        if (! is_string($valeur) || $valeur === '' || $valeur === $key) {
            return $repli;
        }

        return $valeur;
    }

    /**
     * Date lisible (aucun mois abrege en anglais).
     */
    public static function date(?CarbonInterface $date, string $format = 'd M Y'): string
    {
        if (! $date) {
            return '—';
        }

        return Carbon::instance($date)
            ->locale(app()->getLocale())
            ->translatedFormat($format);
    }

    /**
     * Date et heure lisibles.
     */
    public static function dateHeure(?CarbonInterface $date): string
    {
        if (! $date) {
            return '—';
        }

        return self::date($date, 'd M Y').' '.self::t('ui.date.at', 'à').' '.self::date($date, 'H:i');
    }

    /**
     * Lit une chaine traduite, avec une valeur de repli.
     *
     * Le repli garantit un libelle lisible meme si la cle est absente du
     * dictionnaire (cle ajoutee a moitie, fichier de langue incomplet).
     */
    private static function t(string $cle, string $repli): string
    {
        $valeur = trans($cle);

        return is_string($valeur) && $valeur !== '' ? $valeur : $repli;
    }
}
