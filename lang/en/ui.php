<?php

/**
 * UI labels (English).
 *
 * The structure mirrors `lang/fr/ui.php` exactly: a key missing here falls
 * back to the French value (Laravel fallback locale).
 */
return [
    'app' => [
        'name' => 'KARIM CUT',
        'tagline' => 'Cameroon · beauty & style',
        'skip_to_content' => 'Skip to main content',
        'meta_description' => 'Find and book a hairdresser, barber or beauty professional in Cameroon, at the salon or at home.',
    ],

    'errors' => [
        'home' => 'Back to home',
        '403' => [
            'title' => 'Access denied',
            'message' => 'Your account cannot open this page.',
        ],
        '404' => [
            'title' => 'Page not found',
            'message' => 'The address may be wrong, or the page has moved.',
        ],
        '419' => [
            'title' => 'Your session has expired',
            'message' => 'For your security, sign in again and retry.',
        ],
        '429' => [
            'title' => 'Too many attempts',
            'message' => 'Wait a minute before trying again.',
        ],
        '500' => [
            'title' => 'Something went wrong on our side',
            'message' => 'Try again in a moment. If the problem persists, contact support.',
        ],
        '503' => [
            'title' => 'Maintenance in progress',
            'message' => 'KARIM CUT will be back shortly. Try again in a few minutes.',
        ],
    ],

    'nav' => [
        'main' => 'Main navigation',
        'main_mobile' => 'Mobile main navigation',
        'menu' => 'Menu',
        'open_menu' => 'Open navigation',
        'dashboard' => 'Dashboard',
        'search' => 'Search',
        'bookings' => 'Bookings',
        'my_bookings' => 'My bookings',
        'my_payments' => 'My payments',
        'my_reviews' => 'My reviews',
        'my_favorites' => 'My favorites',
        'messaging' => 'Messages',
        'salon_profile' => 'Salon profile',
        'public_preview' => 'Public preview',
        'planning' => 'Schedule',
        'services' => 'My services',
        'employees' => 'Employees',
        'payments' => 'Payments',
        'subscription' => 'Subscription',
        'reminders' => 'Reminders',
        'promotions' => 'Promotions',
        'my_schedule' => 'My agenda',
        'providers' => 'Providers',
        'orders' => 'Orders',
        'professionals' => 'Professionals',
        'payouts' => 'Payouts',
        'settings' => 'Settings',
        'users' => 'Users',
        'subscriptions' => 'Subscriptions',
        'categories' => 'Categories',
        'reservations' => 'Bookings',
        'sidebar' => 'Side navigation',
        'collapse' => 'Collapse the menu',
        'expand' => 'Expand the menu',
        'collapse_short' => 'Collapse',
        'expand_short' => 'Expand',
        'groups' => [
            'activity' => 'Activity',
            'bookings' => 'My appointments',
            'salon' => 'Salon',
            'growth' => 'Client loyalty',
            'finance' => 'Finance',
            'network' => 'Network',
            'platform' => 'Platform',
        ],
        'short' => [
            'home' => 'Home',
            'search' => 'Search',
            'bookings' => 'Bookings',
            'messages' => 'Messages',
            'planning' => 'Schedule',
            'professionals' => 'Pros',
            'payments' => 'Payments',
            'users' => 'Accounts',
        ],
    ],

    'search' => [
        'placeholder' => 'Search for a professional…',
        'label' => 'Global search',
        'submit' => 'Run the search',
    ],

    'public' => [
        'nav_aria' => 'Main navigation',
        'footer_aria' => 'Footer links',
        'home' => 'Home',
        'find_professional' => 'Find a professional',
        'tagline' => 'Hair · barbering · beauty',
        'slogan' => 'Beauty · Style · Confidence',
        'country' => 'Cameroon',
    ],

    'guest' => [
        'eyebrow' => 'The KARIM CUT experience',
        'headline' => 'Your style. Your pros. Your moment.',
        'description' => 'Discover salons, barbers and beauty professionals, then book your next appointment in complete simplicity.',
        'badge' => 'The best of beauty, one appointment away',
        'tagline' => 'Barbering · hair · beauty',
        'slogan' => 'Your beauty, close to home',
    ],

    'common' => [
        'cancel' => 'Cancel',
        'close' => 'Close',
        'confirm' => 'Confirm',
        'save' => 'Save',
        'saving' => 'Saving…',
        'search' => 'Search',
        'filter' => 'Filter',
        'reset' => 'Reset',
        'back' => 'Back',
        'next' => 'Next',
        'previous' => 'Previous',
        'loading' => 'Loading…',
        'actions' => 'Actions',
        'status' => 'Status',
        'date' => 'Date',
        'amount' => 'Amount',
        'details' => 'Details',
        'yes' => 'Yes',
        'no' => 'No',
        'all' => 'All',
        'none' => 'None',
        'optional' => 'optional',
        'required' => 'required',
        'see_more' => 'See more',
        'see_less' => 'See less',
        'empty_title' => 'Nothing to show',
        'empty_description' => 'No data matches your request.',
    ],

    'actions' => [
        'accept' => 'Accept',
        'refuse' => 'Decline',
        'cancel' => 'Cancel',
        'confirm' => 'Confirm',
        'complete' => 'Complete',
        'save' => 'Save',
        'delete' => 'Delete',
        'edit' => 'Edit',
        'view' => 'View',
        'contact' => 'Contact',
        'book' => 'Book',
        'pay' => 'Pay',
        'review' => 'Leave a review',
        'favorite_add' => 'Add to favorites',
        'favorite_remove' => 'Remove from favorites',
        'login' => 'Sign in',
        'logout' => 'Sign out',
        'register' => 'Create an account',
    ],

    'theme' => [
        'label' => 'Theme',
        'light' => 'Light',
        'dark' => 'Dark',
        'system' => 'System',
    ],

    'language' => [
        'label' => 'Language',
        'fr' => 'French',
        'en' => 'English',
    ],

    'pagination' => [
        'label' => 'Pagination',
        'summary' => 'of :total result(s)',
        'previous' => 'Previous',
        'next' => 'Next',
        'page' => 'Page :page',
    ],

    'user_menu' => [
        'my_space' => 'My space',
        'my_profile' => 'My profile',
        'settings' => 'Settings',
        'logout' => 'Sign out',
        'aria_label' => 'Profile menu for :name',
    ],

    'notifications' => [
        'label' => 'Notifications',
        'empty' => 'No notifications',
        'empty_hint' => 'You will be notified here as soon as there is something new.',
        'see_all' => 'See all',
        'unread' => ':count unread|:count unread',
        'mark_read' => 'Mark “:title” as read',
        'mark_all_read' => 'Mark all as read',
        'error' => 'The notification could not be marked as read. Try again in a moment.',
    ],

    /*
     * Notifications: titles and messages.
     *
     * These strings describe system events, never user-entered data. They
     * are stored in French inside the notification, then translated at
     * display time, in the reader's language (see
     * `App\Support\NotificationFeed`).
     */
    'notif' => [
        'titre' => [
            'appel_manque' => 'Missed call',
            'generique' => 'Notification',
            'paiement_collecteur' => 'Payment received via the collector',
            'message' => 'New message',
            'avis' => 'New customer review',
            'professionnel' => 'New professional to review',
            'paiement' => 'Payment recorded',
            'paiement_especes' => 'Payment at the salon recorded',
            'profil_valide' => 'Profile approved',
            'profil_non_valide' => 'Profile not approved',
            'demande_reservation' => 'New booking request',
            'reservation_confirmee' => 'Booking confirmed',
            'reservation_refusee' => 'Booking declined',
            'reservation_annulee' => 'Booking cancelled',
            'reservation_terminee' => 'Service completed',
            'reservation_absent' => 'Customer did not show up',
            'reservation_maj' => 'Booking updated',
            'reversement_effectue' => 'Payout completed',
            'reversement_attente' => 'Payout pending',
            'abonnement_prolongation' => 'Subscription extended',
            'abonnement_formule' => 'Subscription plan changed',
            'abonnement_paiement' => 'Subscription activated',
            'rappel_rendez_vous' => 'Appointment reminder',
            'promotion' => 'New promotion',
        ],
        'message' => [
            'appel_manque' => ':appelant tried to call you.',
            'paiement_collecteur' => ':client paid :montant for :prestataire. A payout of :montant_net is to be transferred.',
            'message' => ':auteur wrote to you: “:extrait”',
            'avis' => ':client left a :note/5 rating: :message',
            'professionnel' => ':nom (:metier) has just created a professional account. Review the file before approving the profile.',
            'paiement' => ':client recorded a payment of :montant for “:service”.',
            'paiement_especes' => 'Your payment of :montant for “:service” was recorded by :prestataire.',
            'profil_valide' => 'Your salon profile is approved: your services and your public showcase are now visible to customers.',
            'profil_non_valide' => 'Your salon profile has not been approved. Complete the missing information and contact the administration to know the reason.',
            'demande_reservation' => ':client requested “:service” for :date.',
            'reservation_confirmee' => 'Your booking “:service” on :date was confirmed by the professional.',
            'reservation_refusee' => 'Your booking “:service” on :date was declined by the professional.',
            'reservation_annulee' => 'Your booking “:service” on :date was cancelled by the professional.',
            'reservation_terminee' => 'Your booking “:service” on :date was completed by the professional.',
            'reservation_absent' => 'Your booking “:service” on :date was not honoured by the customer.',
            'reservation_maj' => 'Your booking “:service” on :date was updated by the professional.',
            'reversement_effectue' => 'The payout of :montant was transferred to your Mobile Money account :numero.',
            'reversement_attente' => ':client paid for “:service” through the platform. A payout of :montant is to be transferred to your Mobile Money account.',
            'abonnement_prolongation' => 'Your “:offre” subscription was extended by the administration (:montant, ending on :echeance).',
            'abonnement_formule' => 'Your subscription was switched to the “:offre” plan by the administration (:montant, ending on :echeance).',
            'abonnement_paiement' => 'Your payment of :montant was received: the “:offre” plan is active until :echeance.',
            'rappel_rendez_vous' => 'Hello :prenom, friendly reminder: you have an appointment on :date at :salon. Service: :prestation — Price: :prix.:precision',
            'promotion' => 'Hello :prenom, :salon offers you “:titre”: :remise. :conditions',
        ],
    ],

    /*
     * Confirmation and error messages shown to the user (flash `success` /
     * `error`). The French values are identical to the previous version:
     * the messages were moved, not rewritten.
     */
    'messages' => [
        'email_verifie' => 'Your email address is confirmed. Welcome to KARIM CUT!',
        'email_verification_echec' => 'The verification email could not be sent. Try again in a few minutes; if the problem persists, contact the KARIM CUT team.',
        'abonnement_offre_gratuite' => 'Your free offer has been activated.',
        'abonnement_demande_enregistree' => 'Your request has been recorded and will be activated once the payment is verified.',
        'abonnement_active' => 'The subscription is activated for one month.',
        'abonnement_refuse' => 'The subscription request was refused.',
        'abonnement_prolonge' => 'The subscription was extended by :mois months.',
        'abonnement_formule_changee' => 'The subscription plan is now “:offre”.',
        'abonnement_formule_identique' => 'The professional is already on the “:offre” plan.',
        'abonnement_paiement_demande' => 'Confirm the payment of :montant on your phone. Your plan will be activated as soon as it is received.',
        'abonnement_paiement_refuse' => 'The payment could not be started. Check the number and try again.',
        'numero_mobile_money_invalide' => 'Enter a 9-digit Cameroonian number, for example 6XX XX XX XX.',
        'relance_envoyee' => 'The reminder was sent to :client.',
        'promotion_creee' => 'The promotion “:titre” has been created.',
        'promotion_mise_a_jour' => 'The promotion “:titre” has been updated.',
        'promotion_desactivee' => 'The promotion “:titre” has been deactivated: it has already been used, it is kept for the record.',
        'promotion_supprimee' => 'The promotion “:titre” has been deleted.',
        'reservation_enregistree' => 'Your booking has been recorded.',
        'reservation_annulee' => 'Your booking has been cancelled.',
        'reservation_reprogrammee' => 'Your booking has been rescheduled.',
        'reservation_annulation_impossible' => 'This booking can no longer be cancelled.',
        'reservation_confirmee' => 'The booking is confirmed.',
        'reservation_refusee' => 'The booking was refused.',
        'reservation_statut_annulee' => 'The booking has been cancelled.',
        'prestation_terminee' => 'The service has been marked as completed.',
        'absence_enregistree' => 'The client no-show has been recorded.',
        'reservation_mise_a_jour' => 'The booking has been updated.',
        'paiement_deja_enregistre' => 'A payment is already recorded for this booking.',
        'commande_non_payable' => 'This booking can no longer be paid.',
        'paiement_collecteur_indisponible' => 'Payment through the platform number is not available yet.',
        'commande_annulee_paiement' => 'This booking is cancelled: no payment can be recorded.',
        'paiement_enregistre' => 'The payment has been recorded for booking #:id.',
        'paiement_client_enregistre' => 'Your payment has been recorded. The professional payout is under way.',
        'paiement_especes_enregistre' => 'The payment of :montant has been recorded for booking #:id.',
        'revenus_detail' => 'At the salon: :direct · To be paid out: :collecteur',
        'avis_publie' => 'Your review has been published.',
        'message_envoye' => 'Your message has been sent.',
        'favori_ajoute' => 'The professional has been added to your favourites.',
        'favori_retire' => 'The professional has been removed from your favourites.',
        'horaires_enregistres' => 'Your opening hours have been saved.',
        'profil_salon_mis_a_jour' => 'Your salon profile has been updated.',
        'prestation_ajoutee' => 'The service has been added.',
        'prestation_mise_a_jour' => 'The service has been updated.',
        'prestation_supprimee' => 'The service has been deleted.',
        'employe_fiche_supprimee' => 'The employee record has been deleted.',
        'employe_ajoute' => 'Employee ":nom" has been added.',
        'employe_mis_a_jour' => 'The ":nom" record has been updated.',
        'reservation_absence' => 'The booking has been marked as a no-show.',
        'employe_sans_fiche' => 'Your account is not linked to any employee record. Please contact the salon.',
        'compte_suspendu' => 'The account has been suspended.',
        'compte_reactive' => 'The account has been reactivated.',
        'profil_valide' => 'The professional profile has been approved.',
        'profil_refuse' => 'The professional profile was refused.',
        'commission_mise_a_jour' => 'The platform commission has been updated.',
        'reglages_enregistres' => 'The platform settings have been saved.',
        'reversement_vire' => 'The payout has been marked as transferred.',
        'reversement_deja_vire' => 'This payout has already been transferred.',
        'reversement_numero_requis' => 'Enter the professional Mobile Money number before validating the transfer.',
        'variante_ajoutee' => 'The variant has been added.',
        'variante_mise_a_jour' => 'The variant has been updated.',
        'variante_supprimee' => 'The variant has been deleted.',
        'categorie_ajoutee' => 'The category has been created.',
        'categorie_mise_a_jour' => 'The category has been updated.',
        'categorie_supprimee' => 'The category has been deleted.',
    ],

    'prestations' => [
        'illustration_alt' => 'Illustration of the :name service',
        'category_label' => 'Category',
        'variants_label' => 'Variants',
        'variant_price' => ':prix · :duree',
    ],

    'roles' => [
        'client' => 'Client area',
        'prestataire' => 'Professional area',
        'employe' => 'Employee area',
        'admin' => 'Administration area',
        'super_admin' => 'Super administration area',
    ],

    'role_labels' => [
        'client' => 'Client',
        'prestataire' => 'Professional',
        'employe' => 'Employee',
        'admin' => 'Administrator',
        'super_admin' => 'Super administrator',
    ],

    'rating' => [
        'label' => 'Rating',
        'stars_one' => ':count star|:count stars',
        'reviews_one' => '(:count review)|(:count reviews)',
        'out_of_five' => ':note out of 5',
    ],

    'validation' => [
        'title' => 'The form could not be saved',
    ],

    'breadcrumb' => [
        'label' => 'Breadcrumb',
    ],

    'stepper' => [
        'label' => 'Booking steps',
    ],

    'drawer' => [
        'navigation' => 'Navigation',
        'close' => 'Close the menu',
    ],

    'toast' => [
        'titles' => [
            'success' => 'Done',
            'error' => 'Action failed',
            'warning' => 'Warning',
            'info' => 'Information',
        ],
        'close' => 'Close the notification',
    ],

    'skeleton' => [
        'loading' => 'Loading',
    ],

    'progress' => [
        'label' => 'Progress',
    ],

    /*
     * Business labels (statuses, professions, payment methods).
     *
     * These describe system states, not user-entered data, so they are
     * translated. They are centralised here because the same status used to
     * be copy-pasted into ten pages with diverging variants.
     */
    'status' => [
        'commande' => [
            'en_attente' => 'Pending',
            'confirmee' => 'Confirmed',
            'confirme' => 'Confirmed',
            'en_cours' => 'In progress',
            'terminee' => 'Completed',
            'completed' => 'Completed',
            'annulee' => 'Cancelled',
            'cancelled' => 'Cancelled',
            'refusee' => 'Declined',
            'no_show' => 'No-show',
        ],
        'paiement' => [
            'paye' => 'Paid',
            'payee' => 'Paid',
            'en_attente' => 'Pending',
            'en_cours' => 'In progress',
            'termine' => 'Completed',
            'terminee' => 'Completed',
            'echec' => 'Failed',
            'failed' => 'Failed',
            'rembourse' => 'Refunded',
            'remboursee' => 'Refunded',
            'annule' => 'Cancelled',
            'annulee' => 'Cancelled',
        ],
        'abonnement' => [
            'actif' => 'Active',
            'en_attente' => 'Pending',
            'refuse' => 'Declined',
            'expire' => 'Expired',
            'suspendu' => 'Suspended',
        ],
        'validation' => [
            'valide' => 'Approved',
            'refuse' => 'Rejected',
            'en_attente' => 'Pending',
            'non_renseigne' => 'Not provided',
        ],
        'virement' => [
            'a_virer' => 'To be paid',
            'vire' => 'Paid out',
        ],
        'canal' => [
            'collecteur' => 'Via the platform',
            'direct' => 'Direct',
        ],
    ],

    'date' => [
        'at' => 'at',
    ],

    /*
     * Labels produced by the server.
     *
     * The controllers return interface labels (statistics, trends, service
     * locations, payment states). They are translated here rather than in
     * every page: the same label shows up on several dashboards, so it must
     * not be duplicated.
     */
    'libelles' => [
        'promotion_type_reduction_pourcentage' => 'Percentage discount',
        'promotion_type_reduction_fixe' => 'Fixed discount',
        'promotion_type_prestation_offerte' => 'Free service',
        'promotion_type_promotion_periode' => 'Promotion over a period',
        'promotion_type_offre_nouveau_client' => 'New customer offer',
        'promotion_type_offre_anniversaire' => 'Birthday offer',
        'promotion_type_offre_heures_creuses' => 'Off-peak hours offer',
        'promotion_unite_pourcentage' => 'Percentage',
        'promotion_unite_montant' => 'Amount in XAF',
        'promotion_raison_service' => 'Does not apply to this service',
        'promotion_raison_periode' => 'Outside the validity period',
        'promotion_raison_nouveau_client' => 'Reserved for the first booking',
        'promotion_raison_anniversaire' => 'Reserved for the birthday',
        'promotion_raison_heures_creuses' => 'Reserved for the listed days and hours',
        'promotion_raison_plafond' => 'Maximum number of uses reached',
        'promotion_raison_plafond_client' => 'You have reached the limit for this promotion',
        'promotion_raison_inactive' => 'Deactivated promotion',
        'professionnels' => 'Professionals',
        'clients' => 'Clients',
        'reservations' => 'Bookings',
        'chiffre_affaires_encaisse' => 'Collected revenue',
        'reservations_aujourdhui' => 'Bookings today',
        'fiches_a_valider' => 'Profiles to approve',
        'confirmees' => 'Confirmed',
        'en_attente' => 'Pending',
        'annulees' => 'Cancelled',
        'total_reservations' => 'Total bookings',
        'professionnels_rencontres' => 'Professionals met',
        'notifications' => 'Notifications',
        'professionnels_actifs' => 'Active professionals',
        'prestations_publiees' => 'Published services',
        'clients_accompagnes' => 'Clients served',
        'revenus_encaisse' => 'Collected revenue',
        'paiements' => 'Payments',
        'commission_plateforme' => 'Platform commission',
        'commission_prelevee' => 'Deducted on your payouts',
        'rendez_vous_venir' => 'Upcoming appointments',
        'prestations' => 'Services',
        'demandes_en_attente' => 'Pending requests',
        'revenus_nets_encaisse' => 'Net revenue collected',
        'confirmes_et_en_attente' => 'Confirmed and pending',
        'dans_votre_catalogue' => 'In your catalogue',
        'a_traiter' => 'To process',
        'paiements_regles' => 'Settled payments',
        'confirme' => 'Confirmed',
        'a_domicile' => 'At your place',
        'au_salon' => 'At the salon',
        'domicile' => 'At home',
        'salon' => 'Salon',
        'encaisse' => 'Collected',
        'en_attente_validation' => 'Pending approval',
        'commandes_ce_mois' => 'Bookings this month',
        'paiements_ce_mois' => 'Payments collected this month',
        'commissions_ce_mois' => 'Commissions this month',
        'paiements_encaisse_ce_mois' => 'Amount collected by the platform this month',
        'commissions_encaissees_ce_mois' => 'Commissions collected this month',
        'commissions_a_recouvrer_ce_mois' => 'Commissions to recover this month',
        'reglements_au_salon_ce_mois' => 'Payments settled at the salon this month',
        'actif' => 'Active',
        'expire' => 'Expired',
        'refuse' => 'Declined',
        'client_supprime' => 'Deleted client',
        'prestataire_supprime' => 'Deleted provider',
        'compte_supprime' => 'Deleted account',
        'point_nom_salon' => 'Missing salon name',
        'point_metier' => 'Profession not provided',
        'point_ville' => 'City not provided',
        'point_quartier' => 'District not provided',
        'point_adresse_salon' => 'Missing salon address',
        'point_telephone_salon' => 'Missing salon phone',
        'point_presentation_salon' => 'Missing salon description',
        'point_photo_vitrine' => 'Missing showcase photo',
        'point_aucune_prestation' => 'No service registered',
        'point_telephone_compte' => 'Missing account phone',
        'point_email_non_verifie' => 'Email address not verified',
    ],

    /*
     * Days of the week (professional schedule).
     */
    'jours' => [
        'lundi' => 'Monday',
        'mardi' => 'Tuesday',
        'mercredi' => 'Wednesday',
        'jeudi' => 'Thursday',
        'vendredi' => 'Friday',
        'samedi' => 'Saturday',
        'dimanche' => 'Sunday',
    ],

    'type_professionnel' => [
        'coiffeur' => 'Hairdresser',
        'coiffeuse' => 'Hairdresser',
        'barbier' => 'Barber',
        'salon_beaute' => 'Beauty salon',
        'default' => 'Professional',
    ],

    'moyen_paiement' => [
        'mobile_money' => 'Mobile Money',
        'orange_money' => 'Orange Money',
        'mtn_momo' => 'MTN MoMo',
        'cash' => 'Cash',
        'especes' => 'Cash',
        'virement' => 'Bank transfer',
        'carte' => 'Bank card',
        'default' => 'Mobile Money',
    ],

    // Plan benefits (same order as config/abonnements.php).
    'plans' => [
        'free' => [
            'Professional profile',
            'Up to 5 services',
            'Bookings and basic statistics',
        ],
        'basic' => [
            'Unlimited services',
            'Calendar and client management',
            'Photo gallery and statistics',
        ],
        'pro' => [
            'All Basic features',
            'Promotions and advanced tools',
            'Advanced statistics and greater visibility',
        ],
        'premium' => [
            'All Pro features',
            'Multi-salon management',
            'Featured placement and marketing tools',
        ],
        'periodes' => [
            'mois' => 'month',
            'sans limite' => 'no time limit',
        ],
    ],

    // Email address verification message.
    'verification_email' => [
        'subject' => 'Confirm your email address — KARIM CUT',
        'greeting' => 'Welcome to KARIM CUT',
        'intro' => 'To activate your account, please confirm that this email address is yours.',
        'action' => 'Confirm my address',
        'expire' => 'This link is valid for :minutes minutes. After that, request a new one from the verification page.',
        'ignore' => 'If you did not create a KARIM CUT account, simply ignore this message.',
        'salutation' => 'The KARIM CUT team',
    ],

    // Messaging (server-generated texts).
    'messagerie' => [
        'extrait' => [
            'image' => 'Photo',
            'video' => 'Video',
            'audio' => 'Voice message',
        ],
        'erreurs' => [
            'vide' => 'Write a message or attach a file.',
            'un_type' => 'Send photos, video and voice messages separately.',
            'image_invalide' => 'One of the images is unreadable or is not an image.',
            'video_trop_longue' => 'The video is longer than :secondes seconds.',
            'audio_trop_long' => 'The voice message is longer than :secondes seconds.',
            'modification_expiree' => 'A message can only be edited for :minutes minutes.',
        ],
        'appels' => [
            'occupe' => 'The other person is already on a call. Try again in a moment.',
            'plus_disponible' => 'This call is no longer available.',
            'termine' => 'The call has ended.',
        ],
    ],

    // API de l'application mobile.
    'api' => [
        'email_non_verifie' => 'Please confirm your email address first (link received at sign-up) before signing in to the app.',
    ],
];
