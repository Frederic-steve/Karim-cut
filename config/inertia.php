<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Server Side Rendering
    |--------------------------------------------------------------------------
    |
    | Le rendu côté serveur (SSR) est désactivé : aucune pile SSR n'est
    | déployée avec KARIM-CUT. Le bundle SSR détecté automatiquement faisait
    | tenter un POST vers 127.0.0.1:13714 à chaque réponse, ce qui ralentit
    | — ou fait échouer — les requêtes.
    |
    | Ce fichier remplace intégralement la configuration du paquet : toutes
    | les clés attendues par `inertiajs/inertia-laravel` y figurent.
    |
    */

    'ssr' => [

        'enabled' => (bool) env('INERTIA_SSR_ENABLED', false),

        'url' => env('INERTIA_SSR_URL', 'http://127.0.0.1:13714'),

        'ensure_bundle_exists' => (bool) env('INERTIA_SSR_ENSURE_BUNDLE_EXISTS', false),

    ],

    /*
    |--------------------------------------------------------------------------
    | Pages
    |--------------------------------------------------------------------------
    |
    | `ensure_pages_exist` contrôle la vérification de l'existence du
    | composant Inertia au rendu. Laisser à `false` pour ne pas bloquer une
    | page dont le composant n'est pas encore publié.
    |
    */

    'ensure_pages_exist' => false,

    'page_paths' => [

        resource_path('js/Pages'),

    ],

    'page_extensions' => [

        'js',
        'jsx',
        'svelte',
        'ts',
        'tsx',
        'vue',

    ],

    'use_script_element_for_initial_page' => (bool) env('INERTIA_USE_SCRIPT_ELEMENT_FOR_INITIAL_PAGE', false),

    /*
    |--------------------------------------------------------------------------
    | Testing
    |--------------------------------------------------------------------------
    |
    | Utilisé pour localiser les composants Inertia lors des assertions
    | (`assertInertia`).
    |
    */

    'testing' => [

        'ensure_pages_exist' => true,

        'page_paths' => [

            resource_path('js/Pages'),

        ],

        'page_extensions' => [

            'js',
            'jsx',
            'svelte',
            'ts',
            'tsx',
            'vue',

        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | History
    |--------------------------------------------------------------------------
    |
    | Les URLs restent lisibles et partageables : pas de chiffrement de
    | l'historique.
    |
    */

    'history' => [

        'encrypt' => (bool) env('INERTIA_ENCRYPT_HISTORY', false),

    ],

];
