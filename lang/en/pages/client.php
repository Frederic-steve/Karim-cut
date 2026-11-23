<?php

/**
 * Client page labels (English).
 *
 * The structure mirrors `lang/fr/pages/client.php` exactly: a key missing
 * here falls back to the French value (Laravel fallback locale).
 */
return [
    'dashboard' => [
        'title' => 'My client area',
        'headline' => 'Welcome to your client area',
        'subtitle' => 'Find your bookings, your payments and the KARIM CUT professionals near you.',
        'actions' => [
            'orders' => 'My orders',
        ],
        'notifications' => [
            'title' => 'Recent notifications',
            'subtitle' => 'The latest updates from your professionals',
            'see_all' => 'See all',
            'empty_description' => 'You will be notified as soon as a professional replies to one of your requests.',
        ],
        'bookings' => [
            'title' => 'My upcoming bookings',
            'subtitle' => 'Your upcoming appointments',
            'see_all' => 'See all',
            'empty_title' => 'No booking',
            'empty_description' => 'Browse the KARIM CUT network and request your first appointment.',
        ],
        'providers' => [
            'title' => 'Recommended professionals',
            'subtitle' => 'Professionals approved by KARIM CUT',
            'view_profile' => 'View the profile',
            'no_review' => 'No review yet',
            'empty_title' => 'No professional',
            'empty_description' => 'Approved profiles will appear here with their services and prices.',
        ],
    ],

    'commandes' => [
        'title' => 'My orders',
        'subtitle' => 'Track each requested service: date, amount and processing status.',
        'table_caption' => 'List of your bookings',
        'columns' => [
            'provider' => 'Professional',
            'service' => 'Service',
        ],
        'actions' => [
            'write' => 'Write',
            'reschedule' => 'Reschedule',
            'validate' => 'Confirm',
            'new_date' => 'New date',
        ],
        'cancel' => [
            'title' => 'Confirm the cancellation?',
            'message' => 'The booking with :provider for “:service” will be cancelled. This action is final.',
            'confirm' => 'Confirm the cancellation',
            'keep' => 'Keep the booking',
        ],
        'empty' => [
            'title' => 'No order',
            'description' => 'Your appointment requests will appear here with their date, amount and status.',
        ],
        'errors' => [
            'cancel' => 'The cancellation failed. Try again in a moment.',
            'reschedule' => 'The rescheduling failed.',
        ],
    ],

    'paiements' => [
        'title' => 'My payments',
        'subtitle' => 'Details of each payment: amount, platform commission and payment method.',
        'table_caption' => 'List of your payments',
        'columns' => [
            'provider' => 'Professional',
            'service' => 'Service',
            'method' => 'Method',
            'channel' => 'Channel',
            'commission' => 'Commission',
        ],
        'channel_label' => 'Channel: :channel',
        'commission_label' => 'Platform commission: :amount',
        'empty' => [
            'title' => 'No payment',
            'description' => 'No payment has been recorded yet. Your payments will appear here after each service.',
        ],
        'actions' => [
            'view_orders' => 'View my orders',
        ],
    ],

    'paiement' => [
        'title' => 'Pay for my booking',
        'subtitle' => 'Pay to the platform Mobile Money number: the commission is deducted and the balance is paid out to the professional.',
        'info' => [
            'title' => 'How does this payment work?',
            'description' => 'Make the transfer to the platform number below, then declare your payment by giving the reference you received by SMS. KARIM CUT automatically deducts its commission and pays the balance to the professional.',
        ],
        'unavailable' => [
            'title' => 'Payment via the platform number is unavailable',
            'description' => 'No collection number is configured for the moment. Contact KARIM CUT support to pay for your booking.',
        ],
        'summary' => [
            'amount' => 'Service amount',
            'commission' => 'Platform commission (:rate %)',
            'net' => 'Paid out to the professional',
        ],
        'steps' => [
            'payment_method' => '1. Choose your payment method',
            'declare' => '2. Declare your transfer',
        ],
        'fields' => [
            'platform_number' => 'Platform number',
            'transfer_amount' => 'Transfer :amount to',
            'reference_label' => 'Transaction reference',
            'reference_placeholder' => 'e.g. MP260723.1234.A12345',
            'reference_hint' => 'Copy the reference you received by SMS after your transfer.',
            'confirmation' => 'I have made the transfer of :amount to the platform number and I confirm this declaration.',
        ],
        'actions' => [
            'confirm_payment' => 'Confirm my payment',
        ],
        'errors' => [
            'submit' => 'The payment declaration failed. Check the information you entered.',
        ],
    ],

    'avis' => [
        'title' => 'My reviews',
        'headline' => 'My reviews and ratings',
        'subtitle' => 'Share your experience: your rating helps other clients choose their professional.',
        'errors' => [
            'title' => 'Publication failed',
            'publish' => 'Your review could not be saved. Check the highlighted fields and try again.',
        ],
        'pending' => [
            'title' => 'To review',
            'subtitle' => 'Completed services waiting for your review',
        ],
        'rating_hint' => 'From 1 (to be improved) to 5 (excellent).',
        'comment' => [
            'label' => 'Comment',
            'placeholder' => 'Describe your experience…',
            'hint' => 'Your comment helps the next clients.',
        ],
        'actions' => [
            'publish' => 'Publish the review',
        ],
        'published' => [
            'title' => 'Review already published',
            'description' => 'Your review for this service has already been sent to the professional.',
        ],
        'pending_empty' => [
            'title' => 'Nothing to review',
            'description' => 'Once your service is complete, you can give it a rating and a comment.',
        ],
        'history' => [
            'title' => 'My review history',
            'subtitle' => 'The reviews you have already published',
            'no_rating' => 'Rating not provided',
            'no_comment' => 'No comment.',
        ],
        'history_empty' => [
            'title' => 'No review published',
            'description' => 'You have not left any review yet. Professionals appreciate feedback from their clients.',
        ],
    ],

    'favoris' => [
        'title' => 'My favorites',
        'subtitle' => 'Your favourite professionals, gathered in one place to find them in one click.',
        'salon_alt' => 'Salon :name',
        'type_fallback' => 'Hair & beauty',
        'no_review' => 'No review',
        'added_on' => 'Added on :date',
        'actions' => [
            'remove' => 'Remove',
        ],
        'empty' => [
            'title' => 'No favorite yet',
            'description' => 'Browse the professionals, open a profile and add it to your favorites to find it here.',
            'browse' => 'Browse the professionals',
        ],
    ],

    'reservation' => [
        'title' => 'Book',
        'headline' => 'Book at :name',
        'subtitle' => 'Choose the service, the date and the place of the appointment: the professional will then confirm it.',
        'back_to_profile' => 'Back to the profile',
        'steps' => [
            'service' => 'Service',
            'employe' => 'Employee',
            'date' => 'Date',
            'place' => 'Place',
            'confirmation' => 'Confirmation',
        ],
        'errors' => [
            'title' => 'Booking failed',
            'submit' => 'Your booking request could not be sent. Check the highlighted fields and try again.',
        ],
        'services' => [
            'title' => 'Choose a service',
            'subtitle' => 'The price and duration of each service',
            'aria_label' => 'List of available services',
            'at_home' => 'At home',
            'at_salon' => 'At the salon',
            'home_unavailable' => 'Home visits not offered',
            'selected' => 'Selected service',
            'empty_title' => 'No service',
            'empty_description' => 'This professional has not published any available service yet.',
        ],
        'appointment' => [
            'title' => 'Your appointment',
            'subtitle' => 'Date, address and estimated total',
            'who_title' => 'Who will carry out the service?',
            'who_hint' => 'Choose the team member who will carry out the service.',
            'who_aria' => 'Employee choice',
            'photo_alt' => 'Photo of :name',
            'date_label' => 'Appointment date',
            'address_label' => 'Appointment address',
            'address_placeholder' => 'Neighbourhood, street, landmark…',
            'travel_label' => 'Travel fees (FCFA)',
            'travel_hint' => 'By default: no additional fees.',
            'total_label' => 'Estimated total',
            'summary_service' => 'Service',
            'summary_travel' => 'Travel fees',
            'summary_line' => 'Service :type · :name',
        ],
        'actions' => [
            'submit' => 'Request the booking',
        ],
    ],

    'prestataire' => [
        'title' => 'Profile of :name',
        'services_none' => 'No service',
        'services_count' => ':count service|:count services',
        'reviews_none' => 'No review',
        'reviews_count' => ':count review|:count reviews',
        'back' => 'Back to the professionals',
        'salon_alt' => 'Salon :name',
        'verified' => 'Verified professional profile',
        'at_home' => 'At home',
        'type_fallback' => 'Hair & beauty',
        'labels' => [
            'city' => 'City',
            'global_rating' => 'Overall rating',
            'address' => 'Address',
            'phone' => 'Phone',
            'home_service' => 'Home service',
        ],
        'home_available' => 'Home appointments available',
        'actions' => [
            'book' => 'Choose a service and book',
            'login' => 'Sign in to book',
            'client_only' => 'Online booking is reserved for client accounts.',
        ],
        'catalogue' => 'Catalogue',
        'services_title' => 'Services offered',
        'services_empty' => [
            'title' => 'No service published',
            'description' => 'This professional has not published their services online yet.',
        ],
        'reviews_eyebrow' => 'Client feedback',
        'reviews_title' => 'Reviews of this professional',
        'review_rating_label' => 'Review rating',
        'reviews_empty' => [
            'title' => 'No review yet',
            'description' => 'Reviews left by clients will appear here.',
        ],
        'gallery_eyebrow' => 'In pictures',
        'gallery_title' => 'The salon',
        'photo_alt' => 'Photo :index of the :name salon',
    ],

    'rechercher' => [
        'title' => 'Search',
        'eyebrow' => 'Professional directory',
        'headline' => 'Find a hairdresser',
        'subtitle' => 'Browse the profiles, services and prices in FCFA for free.',
        'back_home' => 'Back to the home page',
        'errors' => [
            'q' => 'The search must not exceed 100 characters.',
            'ville' => 'The city name must not exceed 100 characters.',
            'lieu' => 'The selected place is invalid.',
            'prix_max' => 'The maximum budget must be a positive whole number.',
        ],
        'results' => ':count professional found|:count professionals found',
        'places' => [
            'any' => 'Salon or home',
            'salon' => 'At the salon',
            'home' => 'At home',
        ],
        'fields' => [
            'service' => 'Service or professional',
            'service_placeholder' => 'Barber, braids…',
            'city' => 'City / neighbourhood',
            'city_placeholder' => 'Douala, Bonamoussadi…',
            'place' => 'Place',
            'budget' => 'Max. budget (FCFA)',
            'budget_placeholder' => 'No limit',
        ],
        'reset_filters' => 'Reset the filters',
        'salon_alt' => 'Salon :name',
        'no_review' => 'No review',
        'from_price' => 'From :price',
        'on_quote' => 'Price on request',
        'view_services' => 'View the services',
        'table_caption' => 'List of the professionals matching your search',
        'columns' => [
            'provider' => 'Professional',
            'city' => 'City',
            'speciality' => 'Speciality',
            'rating' => 'Rating',
            'services' => 'Services',
            'prices' => 'Prices',
            'action' => 'Action',
        ],
        'speciality_fallback' => 'Beauty professional',
        'empty' => [
            'title' => 'No professional matches these criteria.',
            'description' => 'Try another city, another place or a different budget.',
        ],
    ],
];
