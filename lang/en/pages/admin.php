<?php

/**
 * Admin pages labels (English).
 *
 * The structure mirrors `lang/fr/pages/admin.php` exactly: a key missing here
 * falls back to the French value (Laravel fallback locale).
 */
return [
    'eyebrow' => 'Administration area',

    'dashboard' => [
        'page_title' => 'Administration area',
        'title' => 'Dashboard',
        'subtitle' => 'Steer KARIM CUT: providers, bookings and monthly revenue.',
        'action_prestataires' => 'Providers',
        'action_commandes' => 'Bookings',
        'aria_stats' => 'Key indicators',
        'validate_title' => 'Providers to approve',
        'validate_subtitle' => 'Profiles awaiting approval',
        'see_all' => 'See all',
        'no_review' => 'No reviews yet',
        'empty_validate_title' => 'No provider to approve',
        'empty_validate_description' => 'Every professional profile has already been reviewed.',
        'recent_title' => 'Recent bookings',
        'recent_subtitle' => 'The latest recorded bookings',
        'see_everything' => 'See everything',
        'empty_recent_title' => 'No recent booking',
        'empty_recent_description' => 'New client bookings will appear here automatically.',
    ],

    'prestataires' => [
        'page_title' => 'Providers',
        'title' => 'Providers',
        'subtitle' => 'The KARIM CUT professional network: cities, specialties and client ratings.',
        'action_back' => 'Back to the dashboard',
        'aria_directory' => 'Provider directory',
        'no_review' => 'No reviews yet',
        'registered_on' => 'Registered on :date',
        'empty_title' => 'No provider',
        'empty_description' => 'Professionals registered on the platform will appear here.',
    ],

    'commandes' => [
        'page_title' => 'Bookings',
        'title' => 'Bookings',
        'subtitle' => 'Follow every client booking, its provider and how far along it is.',
        'action_back' => 'Back to the dashboard',
        'aria_stats' => 'Booking indicators',
        'aria_list' => 'List of bookings',
        'caption' => 'Recorded bookings',
        'col_reference' => 'Reference',
        'col_client' => 'Client',
        'col_service' => 'Service',
        'col_provider' => 'Provider',
        'col_date' => 'Date',
        'col_amount' => 'Amount',
        'col_status' => 'Status',
        'order_number' => 'Booking #:id',
        'empty_title' => 'No booking',
        'empty_description' => 'Client bookings will appear here as soon as the first booking is recorded.',
    ],

    /*
     * Labels produced by the server.
     *
     * The historical controllers still return French labels (job type,
     * payment method, statistic label). The key is the exact label returned
     * by the server: only the value is translated.
     */
    'libelles' => [
        'Professionnels' => 'Professionals',
        'Clients' => 'Clients',
        'Réservations' => 'Bookings',
        'Chiffre d’affaires encaissé' => 'Collected revenue',
        'Réservations aujourd’hui' => 'Bookings today',
        'Fiches à valider' => 'Profiles to approve',
        'Confirmées' => 'Confirmed',
        'En attente' => 'Pending',
        'Annulées' => 'Cancelled',
        'Total reservations' => 'Total bookings',
        'Coiffeur' => 'Hairdresser',
        'Coiffeuse' => 'Hairdresser',
        'Barbier' => 'Barber',
        'Salon de beauté' => 'Beauty salon',
    ],
];
