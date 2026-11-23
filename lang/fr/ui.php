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
        'tagline' => 'Cameroun · beaute & style',
        'skip_to_content' => 'Aller au contenu principal',
    ],

    'nav' => [
        'main' => 'Navigation principale',
        'main_mobile' => 'Navigation principale mobile',
        'menu' => 'Menu',
        'open_menu' => 'Ouvrir la navigation',
        'dashboard' => 'Tableau de bord',
        'search' => 'Rechercher',
        'bookings' => 'Reservations',
        'my_bookings' => 'Mes reservations',
        'my_payments' => 'Mes paiements',
        'my_reviews' => 'Mes avis',
        'my_favorites' => 'Mes favoris',
        'messaging' => 'Messagerie',
        'salon_profile' => 'Fiche du salon',
        'public_preview' => 'Apercu public',
        'planning' => 'Planning',
        'services' => 'Mes services',
        'employees' => 'Employes',
        'payments' => 'Paiements',
        'subscription' => 'Abonnement',
        'my_schedule' => 'Mon agenda',
        'providers' => 'Prestataires',
        'orders' => 'Commandes',
        'professionals' => 'Professionnels',
        'payouts' => 'Reversements',
        'settings' => 'Reglages',
        'users' => 'Utilisateurs',
        'subscriptions' => 'Abonnements',
        'reservations' => 'Reservations',
        'sidebar' => 'Navigation laterale',
        'collapse' => 'Reduire le menu',
        'expand' => 'Deployer le menu',
        'collapse_short' => 'Reduire',
        'expand_short' => 'Deployer',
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
    ],

    'common' => [
        'cancel' => 'Annuler',
        'close' => 'Fermer',
        'confirm' => 'Confirmer',
        'save' => 'Enregistrer',
        'saving' => 'Enregistrement…',
        'search' => 'Rechercher',
        'filter' => 'Filtrer',
        'reset' => 'Reinitialiser',
        'back' => 'Retour',
        'next' => 'Suivant',
        'previous' => 'Precedent',
        'loading' => 'Chargement…',
        'actions' => 'Actions',
        'status' => 'Statut',
        'date' => 'Date',
        'amount' => 'Montant',
        'details' => 'Details',
        'yes' => 'Oui',
        'no' => 'Non',
        'all' => 'Tous',
        'none' => 'Aucun',
        'optional' => 'facultatif',
        'required' => 'obligatoire',
        'see_more' => 'Voir plus',
        'see_less' => 'Voir moins',
        'empty_title' => 'Rien a afficher',
        'empty_description' => 'Aucune donnee ne correspond a votre demande.',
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
        'book' => 'Reserver',
        'pay' => 'Payer',
        'review' => 'Donner mon avis',
        'favorite_add' => 'Ajouter aux favoris',
        'favorite_remove' => 'Retirer des favoris',
        'login' => 'Connexion',
        'logout' => 'Deconnexion',
        'register' => 'Creer un compte',
    ],

    'theme' => [
        'label' => 'Theme',
        'light' => 'Clair',
        'dark' => 'Sombre',
        'system' => 'Systeme',
    ],

    'language' => [
        'label' => 'Langue',
        'fr' => 'Francais',
        'en' => 'Anglais',
    ],

    'pagination' => [
        'label' => 'Pagination',
        'summary' => 'sur :total resultat(s)',
        'previous' => 'Precedent',
        'next' => 'Suivant',
        'page' => 'Page :page',
    ],

    'user_menu' => [
        'my_space' => 'Mon espace',
        'my_profile' => 'Mon profil',
        'settings' => 'Parametres',
        'logout' => 'Deconnexion',
        'aria_label' => 'Menu du profil de :name',
    ],

    'notifications' => [
        'label' => 'Notifications',
        'empty' => 'Aucune notification',
        'empty_hint' => 'Vous serez prevenu ici des qu\'il y aura du nouveau.',
        'see_all' => 'Tout voir',
        'unread' => ':count non lue|:count non lues',
        'mark_read' => 'Marquer « :title » comme lue',
        'mark_all_read' => 'Tout marquer comme lu',
        'error' => 'La notification n\'a pas pu etre marquee comme lue. Reessayez dans un instant.',
    ],

    'roles' => [
        'client' => 'Espace client',
        'prestataire' => 'Espace professionnel',
        'employe' => 'Espace employe',
        'admin' => 'Espace administration',
        'super_admin' => 'Espace super administration',
    ],

    'role_labels' => [
        'client' => 'Client',
        'prestataire' => 'Professionnel',
        'employe' => 'Employe',
        'admin' => 'Administrateur',
        'super_admin' => 'Super administrateur',
    ],

    'rating' => [
        'label' => 'Note',
        'stars_one' => ':count etoile|:count etoiles',
        'reviews_one' => '(:count avis)|(:count avis)',
    ],

    'validation' => [
        'title' => 'Le formulaire n\'a pas pu etre enregistre',
    ],

    'breadcrumb' => [
        'label' => 'Fil d\'Ariane',
    ],

    'stepper' => [
        'label' => 'Etapes de la reservation',
    ],

    'drawer' => [
        'navigation' => 'Navigation',
        'close' => 'Fermer le menu',
    ],

    'toast' => [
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
];
