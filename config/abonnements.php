<?php

return [
    'plans' => [
        'free' => [
            'nom' => 'Découverte',
            'prix' => 0,
            'periode' => 'sans limite',
            'avantages' => [
                'Profil professionnel',
                'Jusqu’à 5 prestations',
                'Réservations et statistiques de base',
            ],
        ],
        'basic' => [
            'nom' => 'Essentiel',
            'prix' => 5000,
            'periode' => 'mois',
            'avantages' => [
                'Prestations illimitées',
                'Calendrier et gestion des clients',
                'Galerie photo et statistiques',
            ],
        ],
        'pro' => [
            'nom' => 'Pro',
            'prix' => 10000,
            'periode' => 'mois',
            'avantages' => [
                'Toutes les fonctionnalités Basic',
                'Promotions et outils avancés',
                'Statistiques avancées et visibilité renforcée',
            ],
        ],
        'premium' => [
            'nom' => 'Premium',
            'prix' => 20000,
            'periode' => 'mois',
            'avantages' => [
                'Toutes les fonctionnalités Pro',
                'Gestion multi-salons',
                'Mise en avant et outils marketing',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Quotas par offre
    |--------------------------------------------------------------------------
    |
    | Limites appliquees par l'application, et non seulement affichees dans
    | l'interface. `null` signifie « illimite ».
    |
    | - prestations : nombre maximum de prestations dans le catalogue du
    |   professionnel.
    |
    */

    'limites' => [
        'free' => [
            'prestations' => 5,
        ],
        'basic' => [
            'prestations' => null,
        ],
        'pro' => [
            'prestations' => null,
        ],
        'premium' => [
            'prestations' => null,
        ],
    ],
];
