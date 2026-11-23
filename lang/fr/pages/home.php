<?php

/**
 * Libelles de la page d'accueil (francais).
 *
 * Les chaines communes a l'interface (bandeau, pied de page, actions) sont
 * reutilisees depuis `ui.php` : ce fichier ne contient que ce qui est propre
 * a la page d'accueil.
 */
return [
    'title' => 'KARIM CUT — Coiffure, barbier & beauté au Cameroun',

    'nav' => [
        'discover' => 'Découvrir',
    ],

    'hero' => [
        'description' => 'Trouvez votre coiffeur, barbier ou professionnel beauté au Cameroun. Comparez les prestations, consultez les profils et choisissez votre rendez-vous.',
        'how_it_works' => 'Comment ça marche',
        'place_title' => 'Salon ou à domicile',
        'place_description' => 'Choisissez le lieu qui vous convient et échangez avec le professionnel avant votre rendez-vous.',
        'image_alt' => 'Un barbier réalise une coupe dans son salon',
    ],

    'search' => [
        'service_label' => 'Service ou professionnel',
        'service_placeholder' => 'Barbier, tresses, coiffure…',
        'city_label' => 'Ville / quartier',
        'place_label' => 'Lieu',
        'place_any' => 'Salon ou domicile',
        'place_salon' => 'Au salon',
        'place_home' => 'À domicile',
    ],

    /*
     * Les libelles des chiffres cles sont fournis par le serveur, dans
     * l'ordre : ils sont traduits ici par position, avec repli sur la valeur
     * du serveur si l'ordre change.
     */
    'stats' => [
        'active_professionals' => 'Professionnels actifs',
        'published_services' => 'Prestations publiées',
        'bookings' => 'Réservations',
        'clients' => 'Clients accompagnés',
    ],

    'categories' => [
        'eyebrow' => 'Nos métiers',
        'title' => 'Une catégorie pour chaque savoir-faire',
        'pro_one' => ':count pro',
        'pro_other' => ':count pros',
    ],

    'professionals' => [
        'eyebrow' => 'Le réseau',
        'title' => 'Professionnels disponibles',
        'browse_all' => 'Tout parcourir',
        'services_soon' => 'Prestations bientôt en ligne',
        'view_profile' => 'Voir la fiche',
        'empty_title' => 'Aucun professionnel validé pour le moment',
        'empty_description' => 'Les fiches validées par KARIM CUT apparaissent ici avec leurs prestations et leurs tarifs.',
        'explore' => 'Explorer les professionnels',
    ],

    'prestations' => [
        'eyebrow' => 'Prestations',
        'title' => 'Des services clairs, des prix affichés',
    ],

    'testimonials' => [
        'eyebrow' => 'Avis clients',
        'title' => 'Ce qu’en disent nos clients',
    ],

    'how' => [
        'eyebrow' => 'Simple et transparent',
        'title' => 'Consultez le profil avant de réserver.',
        'description' => 'La recherche est ouverte à tous. Vous pouvez parcourir les profils et les prestations sans compte ; connectez-vous uniquement pour envoyer une demande de rendez-vous.',
        'cta' => 'Parcourir les professionnels',
    ],

    'steps' => [
        'search' => [
            'eyebrow' => 'Rechercher',
            'title' => 'Choisissez vos critères',
            'description' => 'Entrez une prestation ou une ville et filtrez par salon ou domicile.',
        ],
        'compare' => [
            'eyebrow' => 'Comparer',
            'title' => 'Ouvrez un profil',
            'description' => 'Consultez spécialité, localisation, services, durée, prix et avis clients.',
        ],
        'book' => [
            'eyebrow' => 'Réserver',
            'title' => 'Envoyez la demande',
            'description' => 'Connectez-vous, choisissez la date et le lieu ; le professionnel vous répond.',
        ],
    ],

    'professional' => [
        'eyebrow' => 'Vous êtes professionnel ?',
        'title' => 'Faites connaître votre savoir-faire.',
        'description' => 'Créez votre profil, publiez vos prestations et recevez des demandes en salon ou à domicile.',
        'cta' => 'Créer un compte professionnel',
    ],
];
