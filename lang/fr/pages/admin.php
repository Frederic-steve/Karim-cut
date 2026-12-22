<?php

/**
 * Libelles des pages d'administration (francais).
 *
 * La structure est identique a celle de `lang/en/pages/admin.php` : une cle
 * absente en anglais retombe automatiquement sur le francais (valeur de
 * secours). Les cles s'utilisent depuis le front via
 * `t('pages.admin.<domaine>.<cle>')`.
 *
 * Les statuts ne sont pas traduits ici : ils passent par l'utilitaire
 * partage `resources/js/utils/statut.js` (famille « commande » ou
 * « validation »).
 */
return [
    'eyebrow' => 'Espace administration',

    'dashboard' => [
        'page_title' => 'Espace administration',
        'title' => 'Tableau de bord',
        'subtitle' => 'Pilotez l’activité KARIM CUT : prestataires, commandes et chiffre d’affaires mensuel.',
        'action_prestataires' => 'Prestataires',
        'action_commandes' => 'Commandes',
        'aria_stats' => 'Indicateurs clés',
        'validate_title' => 'Prestataires récents',
        'validate_subtitle' => 'Les derniers profils inscrits et leur état de validation',
        'see_all' => 'Voir tout',
        'no_review' => 'Aucun avis',
        'empty_validate_title' => 'Aucun prestataire inscrit',
        'empty_validate_description' => 'Les profils professionnels apparaîtront ici dès leur inscription.',
        'recent_title' => 'Réservations récentes',
        'recent_subtitle' => 'Les dernières commandes enregistrées',
        'see_everything' => 'Tout voir',
        'empty_recent_title' => 'Aucune réservation récente',
        'empty_recent_description' => 'Les nouvelles commandes clients apparaîtront ici automatiquement.',
    ],

    'prestataires' => [
        'page_title' => 'Prestataires',
        'title' => 'Prestataires',
        'subtitle' => 'Le réseau des professionnels KARIM CUT : villes, spécialités et notes clients.',
        'action_back' => 'Retour au tableau de bord',
        'aria_directory' => 'Annuaire des prestataires',
        'no_review' => 'Aucun avis',
        'registered_on' => 'Inscrit le :date',
        'empty_title' => 'Aucun prestataire',
        'empty_description' => 'Les professionnels inscrits sur la plateforme apparaîtront ici.',
    ],

    'commandes' => [
        'page_title' => 'Commandes',
        'title' => 'Commandes',
        'subtitle' => 'Suivez toutes les réservations clients, leurs prestataires et leur état d’avancement.',
        'action_back' => 'Retour au tableau de bord',
        'aria_stats' => 'Indicateurs des commandes',
        'aria_list' => 'Liste des commandes',
        'caption' => 'Commandes enregistrées',
        'col_reference' => 'Référence',
        'col_client' => 'Client',
        'col_service' => 'Prestation',
        'col_provider' => 'Prestataire',
        'col_date' => 'Date',
        'col_amount' => 'Montant',
        'col_status' => 'Statut',
        'order_number' => 'Commande #:id',
        'empty_title' => 'Aucune commande',
        'empty_description' => 'Les réservations clients apparaîtront ici dès la première commande enregistrée.',
    ],
];
