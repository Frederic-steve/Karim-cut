<?php

/**
 * Libelles des pages client (francais).
 *
 * Chaque page du domaine client dispose de son propre tableau, accessible
 * depuis le front via `t('pages.client.<page>.<cle>')`.
 *
 * La structure est identique a celle de `lang/en/pages/client.php` : une
 * cle absente en anglais retombe automatiquement sur le francais (valeur de
 * secours).
 *
 * Les statuts ne sont pas traduits ici : ils passent par l'utilitaire
 * partage `resources/js/utils/statut.js`.
 */
return [
    'dashboard' => [
        'eyebrow' => 'Espace client',
        'title' => 'Mon espace client',
        'headline' => 'Bienvenue dans votre espace client',
        'subtitle' => 'Retrouvez vos réservations, vos paiements et les professionnels KARIM CUT près de chez vous.',
        'actions' => [
            'search' => 'Rechercher',
            'orders' => 'Mes commandes',
            'messaging' => 'Messagerie',
            'reviews' => 'Mes avis',
            'payments' => 'Paiements',
            'notifications' => 'Notifications',
        ],
        'notifications' => [
            'title' => 'Notifications récentes',
            'subtitle' => 'Les dernières infos de vos prestataires',
            'see_all' => 'Voir tout',
            'empty_title' => 'Aucune notification',
            'empty_description' => 'Vous serez alerté dès qu\'un prestataire répond à une de vos demandes.',
        ],
        'bookings' => [
            'title' => 'Mes prochaines réservations',
            'subtitle' => 'Vos rendez-vous à venir',
            'see_all' => 'Voir tout',
            'empty_title' => 'Aucune réservation',
            'empty_description' => 'Parcourez le réseau KARIM CUT et demandez votre premier rendez-vous.',
            'find_provider' => 'Trouver un professionnel',
        ],
        'providers' => [
            'title' => 'Prestataires recommandés',
            'subtitle' => 'Des professionnels validés par KARIM CUT',
            'view_profile' => 'Voir le profil',
            'rating_label' => 'Note',
            'no_review' => 'Aucun avis pour le moment',
            'empty_title' => 'Aucun professionnel',
            'empty_description' => 'Les profils validés apparaîtront ici avec leurs prestations et leurs tarifs.',
        ],
    ],

    'commandes' => [
        'eyebrow' => 'Espace client',
        'title' => 'Mes commandes',
        'subtitle' => 'Suivez chaque prestation demandée : date, montant et état de traitement.',
        'table_caption' => 'Liste de vos réservations',
        'breadcrumb' => [
            'space' => 'Mon espace',
            'orders' => 'Mes commandes',
        ],
        'columns' => [
            'provider' => 'Professionnel',
            'service' => 'Prestation',
            'date' => 'Date',
            'status' => 'Statut',
            'amount' => 'Montant',
            'actions' => 'Actions',
        ],
        'actions' => [
            'write' => 'Écrire',
            'pay' => 'Payer',
            'reschedule' => 'Reprogrammer',
            'cancel' => 'Annuler',
            'validate' => 'Valider',
            'close' => 'Fermer',
            'new_date' => 'Nouvelle date',
            'back' => 'Retour',
            'messaging' => 'Messagerie',
            'find_provider' => 'Trouver un professionnel',
        ],
        'cancel' => [
            'title' => 'Confirmer l’annulation ?',
            'message' => 'La réservation de :provider pour « :service » sera annulée. Cette action est définitive.',
            'confirm' => 'Confirmer l’annulation ?',
            'keep' => 'Garder la réservation',
        ],
        'empty' => [
            'title' => 'Aucune commande',
            'description' => 'Vos demandes de rendez-vous apparaîtront ici avec leur date, leur montant et leur statut.',
        ],
        'errors' => [
            'cancel' => 'L\'annulation a échoué. Réessayez dans un instant.',
            'reschedule' => 'La reprogrammation a échoué.',
        ],
    ],

    'paiements' => [
        'eyebrow' => 'Espace client',
        'title' => 'Mes paiements',
        'subtitle' => 'Le détail de chaque règlement : montant, commission plateforme et moyen de paiement.',
        'table_caption' => 'Liste de vos paiements',
        'breadcrumb' => [
            'space' => 'Mon espace',
            'payments' => 'Mes paiements',
        ],
        'columns' => [
            'provider' => 'Professionnel',
            'service' => 'Prestation',
            'date' => 'Date',
            'method' => 'Moyen',
            'channel' => 'Canal',
            'status' => 'Statut',
            'amount' => 'Montant',
            'commission' => 'Commission',
        ],
        'channel_label' => 'Canal : :channel',
        'commission_label' => 'Commission plateforme : :amount',
        'status' => [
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
        'empty' => [
            'title' => 'Aucun paiement',
            'description' => 'Aucun paiement n\'est enregistré pour le moment. Vos règlements apparaîtront ici après chaque prestation.',
        ],
        'actions' => [
            'view_orders' => 'Voir mes commandes',
            'back' => 'Retour',
        ],
    ],

    'paiement' => [
        'eyebrow' => 'Espace client',
        'title' => 'Régler ma commande',
        'subtitle' => 'Payez sur le numéro Mobile Money de la plateforme : la commission est prélevée et le solde est reversé au professionnel.',
        'info' => [
            'title' => 'Comment fonctionne ce paiement ?',
            'description' => 'Effectuez le transfert sur le numéro de la plateforme ci-dessous, puis déclarez votre règlement en indiquant la référence reçue par SMS. KARIM CUT prélève automatiquement sa commission et reverse le solde au professionnel.',
        ],
        'unavailable' => [
            'title' => 'Paiement par le numéro de la plateforme indisponible',
            'description' => 'Aucun numéro de collecte n\'est configuré pour le moment. Contactez l\'administration de KARIM CUT pour régler votre commande.',
        ],
        'summary' => [
            'amount' => 'Montant de la prestation',
            'commission' => 'Commission plateforme (:rate %)',
            'net' => 'Reversé au professionnel',
        ],
        'steps' => [
            'payment_method' => '1. Choisissez votre moyen de paiement',
            'declare' => '2. Déclarez votre transfert',
        ],
        'fields' => [
            'platform_number' => 'Numéro de la plateforme',
            'transfer_amount' => 'Transférez :amount au',
            'reference_label' => 'Référence de la transaction',
            'reference_placeholder' => 'Ex. MP260723.1234.A12345',
            'reference_hint' => 'Reprise de la référence reçue par SMS après votre transfert.',
            'confirmation' => 'J\'ai effectué le transfert de :amount sur le numéro de la plateforme et je confirme cette déclaration.',
        ],
        'breadcrumb' => [
            'space' => 'Mon espace',
            'orders' => 'Mes commandes',
            'payment' => 'Paiement',
        ],
        'actions' => [
            'confirm_payment' => 'Confirmer mon paiement',
            'cancel' => 'Annuler',
            'back' => 'Retour',
        ],
        'errors' => [
            'submit' => 'La déclaration du paiement a échoué. Vérifiez les informations saisies.',
        ],
    ],

    'avis' => [
        'eyebrow' => 'Espace client',
        'title' => 'Mes avis',
        'headline' => 'Mes avis et évaluations',
        'subtitle' => 'Partagez votre expérience : votre note aide les autres clients à choisir leur professionnel.',
        'errors' => [
            'title' => 'Publication impossible',
            'publish' => 'Votre avis n\'a pas pu être enregistré. Vérifiez les champs signalés puis réessayez.',
        ],
        'pending' => [
            'title' => 'À évaluer',
            'subtitle' => 'Les prestations terminées qui attendent votre avis',
        ],
        'rating_label' => 'Note',
        'rating_hint' => 'De 1 (à revoir) à 5 (excellent).',
        'comment' => [
            'label' => 'Commentaire',
            'placeholder' => 'Décrivez votre expérience…',
            'hint' => 'Votre commentaire aide les prochains clients.',
        ],
        'actions' => [
            'publish' => 'Publier l\'avis',
            'back' => 'Retour',
        ],
        'published' => [
            'title' => 'Avis déjà publié',
            'description' => 'Votre avis pour cette prestation a déjà été envoyé au professionnel.',
        ],
        'pending_empty' => [
            'title' => 'Rien à évaluer',
            'description' => 'Une fois votre prestation terminée, vous pourrez lui attribuer une note et un commentaire.',
        ],
        'history' => [
            'title' => 'Historique de mes avis',
            'subtitle' => 'Les avis que vous avez déjà publiés',
            'no_rating' => 'Note non renseignée',
            'no_comment' => 'Sans commentaire.',
        ],
        'history_empty' => [
            'title' => 'Aucun avis publié',
            'description' => 'Vous n\'avez pas encore laissé d\'avis. Les professionnels apprécient le retour de leurs clients.',
        ],
    ],

    'favoris' => [
        'eyebrow' => 'Espace client',
        'title' => 'Mes favoris',
        'subtitle' => 'Vos professionnels préférés, regroupés au même endroit pour les retrouver en un clic.',
        'salon_alt' => 'Salon :name',
        'type_fallback' => 'Coiffure & beauté',
        'no_review' => 'Aucun avis',
        'added_on' => 'Ajouté le :date',
        'actions' => [
            'remove' => 'Retirer',
            'remove_label' => 'Retirer des favoris',
            'find_provider' => 'Trouver un professionnel',
        ],
        'remove_confirm' => [
            'title' => 'Retirer des favoris ?',
            'message' => 'Ce professionnel sera retire de votre liste de favoris.',
            'confirm' => 'Retirer',
        ],
        'empty' => [
            'title' => 'Aucun favori pour l\'instant',
            'description' => 'Parcourez les professionnels, ouvrez une fiche et ajoutez-la à vos favoris pour la retrouver ici.',
            'browse' => 'Parcourrir les professionnels',
        ],
    ],

    'reservation' => [
        'eyebrow' => 'Espace client',
        'title' => 'Réserver',
        'headline' => 'Réserver chez :name',
        'subtitle' => 'Choisissez la prestation, la date et le lieu du rendez-vous : le professionnel vous confirme ensuite.',
        'back_to_profile' => 'Retour au profil',
        'steps' => [
            'service' => 'Prestation',
            'employe' => 'Employé',
            'date' => 'Date',
            'place' => 'Lieu',
            'confirmation' => 'Confirmation',
        ],
        'errors' => [
            'title' => 'Réservation impossible',
            'submit' => 'Votre demande de réservation n\'a pas pu être envoyée. Vérifiez les champs signalés puis réessayez.',
        ],
        'services' => [
            'title' => 'Choisir une prestation',
            'subtitle' => 'Le tarif et la durée de chaque prestation',
            'aria_label' => 'Liste des prestations disponibles',
            'duration_unit' => 'min',
            'at_home' => 'À domicile',
            'at_salon' => 'Au salon',
            'home_unavailable' => 'Déplacements à domicile non proposés',
            'selected' => 'Prestation sélectionnée',
            'empty_title' => 'Aucune prestation',
            'empty_description' => 'Ce professionnel n\'a pas encore publié de prestation disponible.',
            'variants_title' => 'Choisir une formule',
            'variants_hint' => 'Cette prestation propose plusieurs formules, chacune avec son tarif et sa durée.',
            'variant_default' => 'Formule de base',
            'variants_aria' => 'Formules disponibles pour la prestation',
        ],
        'appointment' => [
            'title' => 'Votre rendez-vous',
            'subtitle' => 'Date, adresse et total estimé',
            'who_title' => 'Qui réalise la prestation ?',
            'who_hint' => 'Choisissez le collaborateur du salon qui réalisera la prestation.',
            'who_aria' => 'Choix de l’employé',
            'photo_alt' => 'Photo de :name',
            'date_label' => 'Date du rendez-vous',
            'address_label' => 'Adresse du rendez-vous',
            'address_placeholder' => 'Quartier, rue, repère…',
            'travel_label' => 'Frais de déplacement (FCFA)',
            'travel_hint' => 'Par défaut : aucun frais supplémentaire.',
            'total_label' => 'Total estimé',
            'summary_service' => 'Prestation',
            'summary_variant' => 'Formule',
            'summary_travel' => 'Frais de déplacement',
            'summary_line' => 'Prestation :type · :name',
            'summary_line_alone' => 'Prestation :type',
            'type_at_home' => 'à domicile',
            'type_at_salon' => 'au salon',
        ],
        'actions' => [
            'submit' => 'Demander la réservation',
        ],
    ],

    'prestataire' => [
        'title' => 'Fiche de :name',
        'services_none' => 'Aucune prestation',
        'services_one' => '1 prestation',
        'services_many' => ':count prestations',
        'reviews_none' => 'Aucun avis',
        'reviews_one' => '1 avis',
        'reviews_many' => ':count avis',
        'back' => 'Retour aux professionnels',
        'salon_alt' => 'Salon :name',
        'verified' => 'Profil professionnel vérifié',
        'at_home' => 'À domicile',
        'type_fallback' => 'Coiffure & beauté',
        'breadcrumb' => [
            'home' => 'Accueil',
            'professionals' => 'Professionnels',
            'fallback' => 'Professionnel',
        ],
        'labels' => [
            'city' => 'Ville',
            'global_rating' => 'Note globale',
            'address' => 'Adresse',
            'phone' => 'Téléphone',
            'home_service' => 'Service à domicile',
        ],
        'home_available' => 'Rendez-vous à domicile disponibles',
        'actions' => [
            'book' => 'Choisir une prestation et réserver',
            'login' => 'Connectez-vous pour réserver',
            'client_only' => 'La réservation en ligne est réservée aux comptes clients.',
            'favorite_add' => 'Ajouter aux favoris',
            'favorite_remove' => 'Retirer des favoris',
        ],
        'catalogue' => 'Catalogue',
        'services_title' => 'Prestations proposées',
        'services_empty' => [
            'title' => 'Aucune prestation publiée',
            'description' => 'Ce professionnel n’a pas encore mis ses prestations en ligne.',
        ],
        'reviews_eyebrow' => 'Retours clients',
        'reviews_title' => 'Avis sur ce professionnel',
        'review_rating_label' => 'Note de l’avis',
        'reviews_empty' => [
            'title' => 'Aucun avis pour le moment',
            'description' => 'Les avis laissés par les clients s’afficheront ici.',
        ],
        'gallery_eyebrow' => 'En images',
        'gallery_title' => 'Le salon',
        'photo_alt' => 'Photo :index du salon :name',
    ],

    'rechercher' => [
        'title' => 'Recherche',
        'eyebrow' => 'Annuaire professionnel',
        'headline' => 'Trouver un coiffeur ou une coiffeuse',
        'subtitle' => 'Consultez librement les profils, services et prix en FCFA.',
        'back_home' => 'Retour à l’accueil',
        'errors' => [
            'q' => 'La recherche ne doit pas dépasser 100 caractères.',
            'ville' => 'Le nom de la ville ne doit pas dépasser 100 caractères.',
            'lieu' => 'Le lieu sélectionné est invalide.',
            'prix_max' => 'Le budget maximum doit être un nombre entier positif.',
            'categorie' => 'La catégorie sélectionnée est invalide.',
        ],
        'results_one' => ':count professionnel trouvé',
        'results_many' => ':count professionnels trouvés',
        'places' => [
            'any' => 'Salon ou domicile',
            'salon' => 'En salon',
            'home' => 'À domicile',
        ],
        'categories' => [
            'any' => 'Toutes les catégories',
        ],
        'fields' => [
            'service' => 'Service ou professionnel',
            'service_placeholder' => 'Barbier, tresses…',
            'city' => 'Ville / quartier',
            'city_placeholder' => 'Douala, Bonamoussadi…',
            'place' => 'Lieu',
            'category' => 'Catégorie',
            'budget' => 'Budget max. (FCFA)',
            'budget_placeholder' => 'Sans limite',
        ],
        'actions' => [
            'search' => 'Rechercher',
        ],
        'reset_filters' => 'Réinitialiser les filtres',
        'salon_alt' => 'Salon :name',
        'no_review' => 'Aucun avis',
        'from_price' => 'À partir de :price',
        'on_quote' => 'Services sur devis',
        'view_services' => 'Voir les services',
        'table_caption' => 'Liste des professionnels correspondant à votre recherche',
        'columns' => [
            'provider' => 'Professionnel',
            'city' => 'Ville',
            'speciality' => 'Spécialité',
            'rating' => 'Note',
            'services' => 'Prestations',
            'prices' => 'Tarifs',
            'action' => 'Action',
        ],
        'speciality_fallback' => 'Professionnel beauté',
        'empty' => [
            'title' => 'Aucun professionnel ne correspond à ces critères.',
            'description' => 'Essayez une autre ville, un autre lieu ou un budget différent.',
        ],
    ],
];
