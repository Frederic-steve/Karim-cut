<?php

/**
 * Libelles de l'interface (francais).
 *
 * Ce fichier couvre les libelles partages par toute l'application :
 * navigation, actions courantes, statuts, pagination, theme et langue.
 * Les chaines propres a une page restent dans les pages concernees et sont
 * traduites au fil des vagues de refonte.
 *
 * La structure est identique a celle de `lang/en/ui.php` : une cle absente
 * en anglais retombe automatiquement sur le francais (valeur de secours).
 */
return [
    'app' => [
        'name' => 'KARIM CUT',
        'tagline' => 'Cameroun · beauté & style',
        'skip_to_content' => 'Aller au contenu principal',
        'meta_description' => 'Trouvez et réservez un coiffeur, un barbier ou un professionnel de la beauté au Cameroun, en salon ou à domicile.',
    ],

    'errors' => [
        'home' => 'Retour à l’accueil',
        '403' => [
            'title' => 'Accès refusé',
            'message' => 'Votre compte ne permet pas d’ouvrir cette page.',
        ],
        '404' => [
            'title' => 'Page introuvable',
            'message' => 'L’adresse est peut-être erronée, ou la page a été déplacée.',
        ],
        '419' => [
            'title' => 'Votre session a expiré',
            'message' => 'Par sécurité, reconnectez-vous puis recommencez.',
        ],
        '429' => [
            'title' => 'Trop de tentatives',
            'message' => 'Patientez une minute avant de réessayer.',
        ],
        '500' => [
            'title' => 'Un problème est survenu de notre côté',
            'message' => 'Réessayez dans un instant. Si le problème persiste, contactez le support.',
        ],
        '503' => [
            'title' => 'Maintenance en cours',
            'message' => 'KARIM CUT revient très vite. Réessayez dans quelques minutes.',
        ],
    ],

    'nav' => [
        'main' => 'Navigation principale',
        'main_mobile' => 'Navigation principale mobile',
        'menu' => 'Menu',
        'open_menu' => 'Ouvrir la navigation',
        'dashboard' => 'Tableau de bord',
        'search' => 'Rechercher',
        'bookings' => 'Réservations',
        'my_bookings' => 'Mes réservations',
        'my_payments' => 'Mes paiements',
        'my_reviews' => 'Mes avis',
        'my_favorites' => 'Mes favoris',
        'messaging' => 'Messagerie',
        'salon_profile' => 'Fiche du salon',
        'public_preview' => 'Aperçu public',
        'planning' => 'Planning',
        'services' => 'Mes services',
        'employees' => 'Employés',
        'payments' => 'Paiements',
        'subscription' => 'Abonnement',
        'reminders' => 'Relances',
        'promotions' => 'Promotions',
        'my_schedule' => 'Mon agenda',
        'providers' => 'Prestataires',
        'orders' => 'Commandes',
        'professionals' => 'Professionnels',
        'payouts' => 'Reversements',
        'settings' => 'Réglages',
        'users' => 'Utilisateurs',
        'subscriptions' => 'Abonnements',
        'categories' => 'Catégories',
        'reservations' => 'Réservations',
        'sidebar' => 'Navigation latérale',
        'collapse' => 'Réduire le menu',
        'expand' => 'Déployer le menu',
        'collapse_short' => 'Réduire',
        'expand_short' => 'Déployer',
        'groups' => [
            'activity' => 'Activité',
            'bookings' => 'Mes rendez-vous',
            'salon' => 'Salon',
            'growth' => 'Fidélisation',
            'finance' => 'Finances',
            'network' => 'Réseau',
            'platform' => 'Plateforme',
        ],
        'short' => [
            'home' => 'Accueil',
            'search' => 'Rechercher',
            'bookings' => 'Réservations',
            'messages' => 'Messages',
            'planning' => 'Planning',
            'professionals' => 'Pros',
            'payments' => 'Paiements',
            'users' => 'Comptes',
        ],
    ],

    'search' => [
        'placeholder' => 'Rechercher un professionnel…',
        'label' => 'Recherche globale',
        'submit' => 'Lancer la recherche',
    ],

    'public' => [
        'nav_aria' => 'Navigation principale',
        'footer_aria' => 'Liens de pied de page',
        'home' => 'Accueil',
        'find_professional' => 'Trouver un professionnel',
        'tagline' => 'Coiffure · barbier · beauté',
        'slogan' => 'Beauté · Style · Confiance',
        'country' => 'Cameroun',
    ],

    'guest' => [
        'eyebrow' => 'L’expérience KARIM CUT',
        'headline' => 'Votre style. Vos pros. Votre moment.',
        'description' => 'Découvrez les salons, barbiers et professionnels de beauté, puis réservez votre prochain rendez-vous en toute simplicité.',
        'badge' => 'Le meilleur de la beauté, à portée de rendez-vous',
        'tagline' => 'Barbier · coiffure · beauté',
        'slogan' => 'Votre beauté, près de chez vous',
    ],

    'common' => [
        'cancel' => 'Annuler',
        'close' => 'Fermer',
        'confirm' => 'Confirmer',
        'save' => 'Enregistrer',
        'saving' => 'Enregistrement…',
        'search' => 'Rechercher',
        'filter' => 'Filtrer',
        'reset' => 'Réinitialiser',
        'back' => 'Retour',
        'next' => 'Suivant',
        'previous' => 'Précédent',
        'loading' => 'Chargement…',
        'actions' => 'Actions',
        'status' => 'Statut',
        'date' => 'Date',
        'amount' => 'Montant',
        'details' => 'Détails',
        'yes' => 'Oui',
        'no' => 'Non',
        'all' => 'Tous',
        'none' => 'Aucun',
        'optional' => 'facultatif',
        'required' => 'obligatoire',
        'see_more' => 'Voir plus',
        'see_less' => 'Voir moins',
        'empty_title' => 'Rien à afficher',
        'empty_description' => 'Aucune donnée ne correspond à votre demande.',
    ],

    'actions' => [
        'accept' => 'Accepter',
        'refuse' => 'Refuser',
        'cancel' => 'Annuler',
        'confirm' => 'Confirmer',
        'complete' => 'Terminer',
        'save' => 'Enregistrer',
        'delete' => 'Supprimer',
        'edit' => 'Modifier',
        'view' => 'Voir',
        'contact' => 'Contacter',
        'book' => 'Réserver',
        'pay' => 'Payer',
        'review' => 'Donner mon avis',
        'favorite_add' => 'Ajouter aux favoris',
        'favorite_remove' => 'Retirer des favoris',
        'login' => 'Connexion',
        'logout' => 'Déconnexion',
        'register' => 'Créer un compte',
    ],

    'theme' => [
        'label' => 'Thème',
        'light' => 'Clair',
        'dark' => 'Sombre',
        'system' => 'Système',
    ],

    'language' => [
        'label' => 'Langue',
        'fr' => 'Français',
        'en' => 'Anglais',
    ],

    'pagination' => [
        'label' => 'Pagination',
        'summary' => 'sur :total résultat(s)',
        'previous' => 'Précédent',
        'next' => 'Suivant',
        'page' => 'Page :page',
    ],

    'user_menu' => [
        'my_space' => 'Mon espace',
        'my_profile' => 'Mon profil',
        'settings' => 'Paramètres',
        'logout' => 'Déconnexion',
        'aria_label' => 'Menu du profil de :name',
    ],

    'notifications' => [
        'label' => 'Notifications',
        'empty' => 'Aucune notification',
        'empty_hint' => 'Vous serez prévenu ici dès qu\'il y aura du nouveau.',
        'see_all' => 'Tout voir',
        'unread' => ':count non lue|:count non lues',
        'mark_read' => 'Marquer « :title » comme lue',
        'mark_all_read' => 'Tout marquer comme lu',
        'error' => 'La notification n\'a pas pu être marquée comme lue. Réessayez dans un instant.',
    ],

    /*
     * Notifications : titres et messages.
     *
     * Ces chaines decrivent des evenements du systeme, jamais des donnees
     * saisies par les utilisateurs. Elles sont enregistrees en francais dans
     * la notification, puis retraduites au moment de l'affichage, dans la
     * langue du lecteur (voir `App\Support\NotificationFeed`).
     */
    'notif' => [
        'titre' => [
            'appel_manque' => 'Appel manqué',
            'generique' => 'Notification',
            'paiement_collecteur' => 'Paiement reçu via le collecteur',
            'message' => 'Nouveau message',
            'avis' => 'Nouvel avis client',
            'professionnel' => 'Nouveau professionnel à vérifier',
            'paiement' => 'Paiement enregistré',
            'paiement_especes' => 'Paiement au salon enregistré',
            'profil_valide' => 'Profil validé',
            'profil_non_valide' => 'Profil non validé',
            'demande_reservation' => 'Nouvelle demande de réservation',
            'reservation_confirmee' => 'Réservation confirmée',
            'reservation_refusee' => 'Réservation refusée',
            'reservation_annulee' => 'Réservation annulée',
            'reservation_terminee' => 'Prestation terminée',
            'reservation_absent' => 'Client absent',
            'reservation_maj' => 'Réservation mise à jour',
            'reversement_effectue' => 'Reversement effectué',
            'reversement_attente' => 'Reversement en attente',
            'abonnement_prolongation' => 'Abonnement prolongé',
            'abonnement_formule' => 'Formule d’abonnement modifiée',
            'abonnement_paiement' => 'Abonnement activé',
            'rappel_rendez_vous' => 'Rappel de rendez-vous',
            'promotion' => 'Nouvelle promotion',
        ],
        'message' => [
            'appel_manque' => ':appelant a essayé de vous appeler.',
            'paiement_collecteur' => ':client a réglé :montant pour :prestataire. Un reversement de :montant_net est à virer.',
            'message' => ':auteur vous a écrit : « :extrait »',
            'avis' => ':client a laissé une note de :note/5 : :message',
            'professionnel' => ':nom (:metier) vient de créer un compte professionnel. Consultez sa fiche avant de valider le profil.',
            'paiement' => ':client a enregistré un paiement de :montant pour « :service ».',
            'paiement_especes' => 'Votre règlement de :montant pour « :service » a été enregistré par :prestataire.',
            'profil_valide' => 'Votre fiche de salon est validée : vos prestations et votre vitrine publique sont désormais visibles par les clients.',
            'profil_non_valide' => 'Votre fiche de salon n\'a pas été validée. Complétez les informations manquantes et contactez l\'administration pour connaître le motif.',
            'demande_reservation' => ':client a demandé « :service » pour le :date.',
            'reservation_confirmee' => 'Votre réservation « :service » du :date a été confirmée par le professionnel.',
            'reservation_refusee' => 'Votre réservation « :service » du :date a été refusée par le professionnel.',
            'reservation_annulee' => 'Votre réservation « :service » du :date a été annulée par le professionnel.',
            'reservation_terminee' => 'Votre réservation « :service » du :date a été réalisée par le professionnel.',
            'reservation_absent' => 'Votre réservation « :service » du :date n’a pas honoré le rendez-vous.',
            'reservation_maj' => 'Votre réservation « :service » du :date a été mise à jour par le professionnel.',
            'reversement_effectue' => 'Le reversement de :montant a été viré sur votre compte Mobile Money :numero.',
            'reversement_attente' => ':client a réglé « :service » via la plateforme. Un reversement de :montant est à virer sur votre compte Mobile Money.',
            'abonnement_prolongation' => 'Votre abonnement « :offre » a été prolongé par l’administration (:montant, échéance le :echeance).',
            'abonnement_formule' => 'Votre abonnement a été basculé sur la formule « :offre » par l’administration (:montant, échéance le :echeance).',
            'abonnement_paiement' => 'Votre paiement de :montant a été reçu : la formule « :offre » est active jusqu’au :echeance.',
            'rappel_rendez_vous' => 'Bonjour :prenom, petit rappel : vous avez un rendez-vous le :date chez :salon. Prestation : :prestation — Prix : :prix.:precision',
            'promotion' => 'Bonjour :prenom, :salon vous propose « :titre » : :remise. :conditions',
        ],
    ],

    /*
     * Messages de confirmation et d'erreur renvoyes a l'utilisateur
     * (flash `success` / `error`). Les valeurs francaises sont identiques
     * a celles de la version precedente : les messages ont ete deplaces,
     * pas reecrits.
     */
    'messages' => [
        'email_verifie' => 'Votre adresse e-mail est confirmée. Bienvenue sur KARIM CUT !',
        'email_verification_echec' => 'L’e-mail de vérification n’a pas pu être envoyé. Réessayez dans quelques minutes ; si le problème persiste, contactez l’équipe KARIM CUT.',
        'abonnement_offre_gratuite' => 'Votre offre gratuite est activée.',
        'abonnement_demande_enregistree' => 'Votre demande est enregistrée et sera activée après vérification du paiement.',
        'abonnement_active' => 'L’abonnement est activé pour un mois.',
        'abonnement_refuse' => 'La demande d’abonnement a été refusée.',
        'abonnement_prolonge' => 'L’abonnement a été prolongé de :mois mois.',
        'abonnement_formule_changee' => 'La formule de l’abonnement est désormais « :offre ».',
        'abonnement_formule_identique' => 'Le professionnel est déjà sur la formule « :offre ».',
        'abonnement_paiement_demande' => 'Validez le paiement de :montant sur votre téléphone. Votre formule s’activera dès sa réception.',
        'abonnement_paiement_refuse' => 'Le paiement n’a pas pu être lancé. Vérifiez le numéro et réessayez.',
        'numero_mobile_money_invalide' => 'Saisissez un numéro camerounais à 9 chiffres, par exemple 6XX XX XX XX.',
        'relance_envoyee' => 'Le rappel a été envoyé à :client.',
        'promotion_creee' => 'La promotion « :titre » a été créée.',
        'promotion_mise_a_jour' => 'La promotion « :titre » a été mise à jour.',
        'promotion_desactivee' => 'La promotion « :titre » a été désactivée : elle a déjà été utilisée, elle est conservée pour l’historique.',
        'promotion_supprimee' => 'La promotion « :titre » a été supprimée.',
        'reservation_enregistree' => 'Votre réservation a bien été enregistrée.',
        'reservation_annulee' => 'Votre réservation a bien été annulée.',
        'reservation_reprogrammee' => 'Votre réservation a bien été reprogrammée.',
        'reservation_annulation_impossible' => 'Cette réservation ne peut plus être annulée.',
        'reservation_confirmee' => 'La réservation est confirmée.',
        'reservation_refusee' => 'La réservation a été refusée.',
        'reservation_statut_annulee' => 'La réservation a été annulée.',
        'prestation_terminee' => 'La prestation est marquée comme terminée.',
        'absence_enregistree' => 'La absence du client a été enregistrée.',
        'reservation_mise_a_jour' => 'La réservation a été mise à jour.',
        'paiement_deja_enregistre' => 'Un paiement est déjà enregistré pour cette commande.',
        'commande_non_payable' => 'Cette commande n’est plus payable.',
        'paiement_collecteur_indisponible' => 'Le paiement par le numéro de la plateforme n’est pas encore disponible.',
        'commande_annulee_paiement' => 'Cette commande est annulée : aucun paiement ne peut être enregistré.',
        'paiement_enregistre' => 'Le paiement a bien été enregistré pour la commande #:id.',
        'paiement_client_enregistre' => 'Votre paiement a bien été enregistré. Le reversement du professionnel est en cours.',
        'paiement_especes_enregistre' => 'Le règlement de :montant a été enregistré pour la commande #:id.',
        'revenus_detail' => 'Au salon : :direct · À reverser : :collecteur',
        'avis_publie' => 'Votre avis a bien été publié.',
        'message_envoye' => 'Votre message a été envoyé.',
        'favori_ajoute' => 'Le professionnel a été ajouté à vos favoris.',
        'favori_retire' => 'Le professionnel a été retiré de vos favoris.',
        'horaires_enregistres' => 'Vos horaires ont été enregistrés.',
        'profil_salon_mis_a_jour' => 'La fiche de votre salon a été mise à jour.',
        'prestation_ajoutee' => 'La prestation a été ajoutée.',
        'prestation_mise_a_jour' => 'La prestation a été mise à jour.',
        'prestation_supprimee' => 'La prestation a été supprimée.',
        'employe_fiche_supprimee' => 'La fiche de l’employé a été supprimée.',
        'employe_ajoute' => 'L’employé « :nom » a été ajouté.',
        'employe_mis_a_jour' => 'La fiche de « :nom » a été mise à jour.',
        'reservation_absence' => 'La réservation est marquée comme absence.',
        'employe_sans_fiche' => 'Votre compte n’est rattaché à aucune fiche d’employé. Contactez le salon.',
        'compte_suspendu' => 'Le compte a été suspendu.',
        'compte_reactive' => 'Le compte a été réactivé.',
        'profil_valide' => 'Le profil professionnel a été validé.',
        'profil_refuse' => 'Le profil professionnel a été refusé.',
        'commission_mise_a_jour' => 'La commission globale a été mise à jour.',
        'reglages_enregistres' => 'Les réglages de la plateforme ont été enregistrés.',
        'reversement_vire' => 'Le reversement a été marqué comme viré.',
        'reversement_deja_vire' => 'Ce reversement a déjà été viré.',
        'reversement_numero_requis' => 'Renseignez le numéro Mobile Money du professionnel avant de valider le virement.',
        'variante_ajoutee' => 'La variante a été ajoutée.',
        'variante_mise_a_jour' => 'La variante a été mise à jour.',
        'variante_supprimee' => 'La variante a été supprimée.',
        'categorie_ajoutee' => 'La catégorie a été créée.',
        'categorie_mise_a_jour' => 'La catégorie a été mise à jour.',
        'categorie_supprimee' => 'La catégorie a été supprimée.',
    ],

    'prestations' => [
        'illustration_alt' => 'Illustration de la prestation :name',
        'category_label' => 'Catégorie',
        'variants_label' => 'Variantes',
        'variant_price' => ':prix · :duree',
    ],

    'roles' => [
        'client' => 'Espace client',
        'prestataire' => 'Espace professionnel',
        'employe' => 'Espace employé',
        'admin' => 'Espace administration',
        'super_admin' => 'Espace super administration',
    ],

    'role_labels' => [
        'client' => 'Client',
        'prestataire' => 'Professionnel',
        'employe' => 'Employé',
        'admin' => 'Administrateur',
        'super_admin' => 'Super administrateur',
    ],

    'rating' => [
        'label' => 'Note',
        'stars_one' => ':count étoile|:count étoiles',
        'reviews_one' => '(:count avis)|(:count avis)',
        'out_of_five' => ':note sur 5',
    ],

    'validation' => [
        'title' => 'Le formulaire n\'a pas pu être enregistré',
    ],

    'breadcrumb' => [
        'label' => 'Fil d\'Ariane',
    ],

    'stepper' => [
        'label' => 'Étapes de la réservation',
    ],

    'drawer' => [
        'navigation' => 'Navigation',
        'close' => 'Fermer le menu',
    ],

    'toast' => [
        'titles' => [
            'success' => 'Opération réussie',
            'error' => 'Action impossible',
            'warning' => 'Attention',
            'info' => 'Information',
        ],
        'close' => 'Fermer la notification',
    ],

    'skeleton' => [
        'loading' => 'Chargement en cours',
    ],

    'progress' => [
        'label' => 'Progression',
    ],

    /*
     * Libelles metier (statuts, metiers, moyens de paiement).
     *
     * Ces chaines decrivent des etats du systeme, pas des donnees saisies
     * par les utilisateurs : elles sont donc traduites. Elles sont
     * centralisees ici parce que le meme statut etait recopie dans dix
     * pages, avec des variantes divergentes.
     */
    'status' => [
        'commande' => [
            'en_attente' => 'En attente',
            'confirmee' => 'Confirmée',
            'confirme' => 'Confirmé',
            'en_cours' => 'En cours',
            'terminee' => 'Terminée',
            'completed' => 'Terminée',
            'annulee' => 'Annulée',
            'cancelled' => 'Annulée',
            'refusee' => 'Refusée',
            'no_show' => 'Client absent',
        ],
        'paiement' => [
            'paye' => 'Payé',
            'payee' => 'Payée',
            'en_attente' => 'En attente',
            'en_cours' => 'En cours',
            'termine' => 'Terminé',
            'terminee' => 'Terminée',
            'echec' => 'Échec',
            'failed' => 'Échec',
            'rembourse' => 'Remboursé',
            'remboursee' => 'Remboursée',
            'annule' => 'Annulé',
            'annulee' => 'Annulée',
        ],
        'abonnement' => [
            'actif' => 'Actif',
            'en_attente' => 'En attente',
            'refuse' => 'Refusé',
            'expire' => 'Expiré',
            'suspendu' => 'Suspendu',
        ],
        'validation' => [
            'valide' => 'Validé',
            'refuse' => 'Refusé',
            'en_attente' => 'En attente',
            'non_renseigne' => 'Non renseigné',
        ],
        'virement' => [
            'a_virer' => 'À virer',
            'vire' => 'Viré',
        ],
        'canal' => [
            'collecteur' => 'Via la plateforme',
            'direct' => 'Direct',
        ],
    ],

    'date' => [
        'at' => 'à',
    ],

    /*
     * Libelles produits par le serveur.
     *
     * Les controleurs renvoie des libelles d'interface (statistiques,
     * tendances, lieux de prestation, etats d'un paiement). Ils sont
     * traduits ici plutot que dans chaque page : un meme libelle apparait
     * dans plusieurs tableaux de bord, il ne doit donc pas etre duplique.
     */
    'libelles' => [
        'promotion_type_reduction_pourcentage' => 'Réduction en pourcentage',
        'promotion_type_reduction_fixe' => 'Réduction fixe',
        'promotion_type_prestation_offerte' => 'Prestation offerte',
        'promotion_type_promotion_periode' => 'Promotion sur une période',
        'promotion_type_offre_nouveau_client' => 'Offre nouveau client',
        'promotion_type_offre_anniversaire' => 'Offre anniversaire',
        'promotion_type_offre_heures_creuses' => 'Offre heures creuses',
        'promotion_unite_pourcentage' => 'Pourcentage',
        'promotion_unite_montant' => 'Montant en FCFA',
        'promotion_raison_service' => 'Ne s’applique pas à cette prestation',
        'promotion_raison_periode' => 'Hors de la période de validité',
        'promotion_raison_nouveau_client' => 'Réservée à la première réservation',
        'promotion_raison_anniversaire' => 'Réservée au jour anniversaire',
        'promotion_raison_heures_creuses' => 'Réservée aux jours et heures indiqués',
        'promotion_raison_plafond' => 'Nombre maximal d’utilisations atteint',
        'promotion_raison_plafond_client' => 'Vous avez atteint la limite pour cette promotion',
        'promotion_raison_inactive' => 'Promotion désactivée',
        'professionnels' => 'Professionnels',
        'clients' => 'Clients',
        'reservations' => 'Réservations',
        'chiffre_affaires_encaisse' => 'Chiffre d’affaires encaissé',
        'reservations_aujourdhui' => 'Réservations aujourd’hui',
        'fiches_a_valider' => 'Fiches à valider',
        'confirmees' => 'Confirmées',
        'en_attente' => 'En attente',
        'annulees' => 'Annulées',
        'total_reservations' => 'Total réservations',
        'professionnels_rencontres' => 'Professionnels rencontrés',
        'notifications' => 'Notifications',
        'professionnels_actifs' => 'Professionnels actifs',
        'prestations_publiees' => 'Prestations publiées',
        'clients_accompagnes' => 'Clients accompagnés',
        'revenus_encaisse' => 'Revenus encaissés',
        'paiements' => 'Paiements',
        'commission_plateforme' => 'Commission plateforme',
        'commission_prelevee' => 'Prélevée sur vos reversements',
        'rendez_vous_venir' => 'Rendez-vous à venir',
        'prestations' => 'Prestations',
        'demandes_en_attente' => 'Demandes en attente',
        'revenus_nets_encaisse' => 'Revenus nets encaissés',
        'confirmes_et_en_attente' => 'Confirmés et en attente',
        'dans_votre_catalogue' => 'Dans votre catalogue',
        'a_traiter' => 'À traiter',
        'paiements_regles' => 'Paiements réglés',
        'confirme' => 'Confirmé',
        'a_domicile' => 'À domicile',
        'au_salon' => 'Au salon',
        'domicile' => 'Domicile',
        'salon' => 'Salon',
        'encaisse' => 'Encaissé',
        'en_attente_validation' => 'En attente de validation',
        'commandes_ce_mois' => 'Commandes ce mois',
        'paiements_ce_mois' => 'Paiements encaissés ce mois',
        'commissions_ce_mois' => 'Commissions ce mois',
        'paiements_encaisse_ce_mois' => 'Montant encaissé par la plateforme ce mois',
        'commissions_encaissees_ce_mois' => 'Commissions encaissées ce mois',
        'commissions_a_recouvrer_ce_mois' => 'Commissions à recouvrer ce mois',
        'reglements_au_salon_ce_mois' => 'Règlements au salon ce mois',
        'actif' => 'Actif',
        'expire' => 'Expiré',
        'refuse' => 'Refusé',
        'client_supprime' => 'Client supprimé',
        'prestataire_supprime' => 'Prestataire supprimé',
        'compte_supprime' => 'Compte supprimé',
        'point_nom_salon' => 'Nom du salon manquant',
        'point_metier' => 'Métier non renseigné',
        'point_ville' => 'Ville non renseignée',
        'point_quartier' => 'Quartier non renseigné',
        'point_adresse_salon' => 'Adresse du salon manquante',
        'point_telephone_salon' => 'Téléphone du salon manquant',
        'point_presentation_salon' => 'Présentation du salon manquante',
        'point_photo_vitrine' => 'Photo de vitrine manquante',
        'point_aucune_prestation' => 'Aucune prestation enregistrée',
        'point_telephone_compte' => 'Téléphone du compte manquant',
        'point_email_non_verifie' => 'Adresse e-mail non vérifiée',
    ],

    /*
     * Jours de la semaine (planning du professionnel).
     */
    'jours' => [
        'lundi' => 'Lundi',
        'mardi' => 'Mardi',
        'mercredi' => 'Mercredi',
        'jeudi' => 'Jeudi',
        'vendredi' => 'Vendredi',
        'samedi' => 'Samedi',
        'dimanche' => 'Dimanche',
    ],

    'type_professionnel' => [
        'coiffeur' => 'Coiffeur',
        'coiffeuse' => 'Coiffeuse',
        'barbier' => 'Barbier',
        'salon_beaute' => 'Salon de beauté',
        'default' => 'Professionnel',
    ],

    'moyen_paiement' => [
        'mobile_money' => 'Mobile Money',
        'orange_money' => 'Orange Money',
        'mtn_momo' => 'MTN MoMo',
        'cash' => 'Espèces',
        'especes' => 'Espèces',
        'virement' => 'Virement bancaire',
        'carte' => 'Carte bancaire',
        'default' => 'Mobile Money',
    ],

    // Avantages des offres (meme ordre que config/abonnements.php).
    'plans' => [
        'free' => [
            'Profil professionnel',
            'Jusqu’à 5 prestations',
            'Réservations et statistiques de base',
        ],
        'basic' => [
            'Prestations illimitées',
            'Calendrier et gestion des clients',
            'Galerie photo et statistiques',
        ],
        'pro' => [
            'Toutes les fonctionnalités Basic',
            'Promotions et outils avancés',
            'Statistiques avancées et visibilité renforcée',
        ],
        'premium' => [
            'Toutes les fonctionnalités Pro',
            'Gestion multi-salons',
            'Mise en avant et outils marketing',
        ],
        'periodes' => [
            'mois' => 'mois',
            'sans limite' => 'sans limite',
        ],
    ],

    // E-mail de verification de l'adresse.
    'verification_email' => [
        'subject' => 'Confirmez votre adresse e-mail — KARIM CUT',
        'greeting' => 'Bienvenue sur KARIM CUT',
        'intro' => 'Pour activer votre compte, confirmez que cette adresse e-mail est bien la vôtre.',
        'action' => 'Confirmer mon adresse',
        'expire' => 'Ce lien est valable :minutes minutes. Passé ce délai, demandez-en un nouveau depuis la page de vérification.',
        'ignore' => 'Si vous n’avez pas créé de compte KARIM CUT, ignorez simplement ce message.',
        'salutation' => 'L’équipe KARIM CUT',
    ],

    // Messagerie (textes produits par le serveur).
    'messagerie' => [
        'extrait' => [
            'image' => 'Photo',
            'video' => 'Vidéo',
            'audio' => 'Message vocal',
        ],
        'erreurs' => [
            'vide' => 'Écrivez un message ou joignez un fichier.',
            'un_type' => 'Envoyez les photos, la vidéo et le message vocal séparément.',
            'image_invalide' => 'Une des images est illisible ou n’est pas une image.',
            'video_trop_longue' => 'La vidéo dépasse :secondes secondes.',
            'audio_trop_long' => 'Le message vocal dépasse :secondes secondes.',
            'modification_expiree' => 'Un message ne peut être modifié que pendant :minutes minutes.',
        ],
        'appels' => [
            'occupe' => 'Votre interlocuteur est déjà en ligne. Réessayez dans un instant.',
            'plus_disponible' => 'Cet appel n’est plus disponible.',
            'termine' => 'L’appel est terminé.',
        ],
    ],

    // API de l'application mobile.
    'api' => [
        'email_non_verifie' => 'Confirmez d’abord votre adresse e-mail (lien reçu à l’inscription) avant de vous connecter à l’application.',
    ],
];
