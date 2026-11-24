<?php

/**
 * Libelles du centre de notifications (francais).
 *
 * Les chaines deja partagees par toute l'interface (`notifications.*`,
 * `common.*`, `actions.*`) sont reutilisees telles quelles : ce fichier ne
 * contient que les libelles propres a la page.
 *
 * Le titre et le message d'une notification sont des textes systeme :
 * ils sont traduits cote serveur (voir `App\Support\NotificationFeed`) et
 * arrives deja traduits dans la page.
 */
return [
    'index' => [
        'title' => 'Centre de notifications',
        'subtitle' => 'Vos alertes et l\'état de vos demandes, au même endroit.',
        'error_title' => 'Action impossible',
        'error_message' => 'La notification n\'a pas pu être marquée comme lue. Réessayez dans un instant.',
        'badge_new' => 'Nouveau',
        'badge_read' => 'Lu',
        'mark_read' => 'Marquer comme lu',
        'confirm_title' => 'Confirmer l\'action ?',
        'confirm_message' => 'Une notification marquée comme lue ne peut plus être signalée comme nouvelle.',
        'empty_description' => 'Vous n\'avez aucune notification à afficher pour le moment.',
        'back_to_space' => 'Retour à mon espace',
    ],
];
