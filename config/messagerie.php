<?php

/*
|--------------------------------------------------------------------------
| Messagerie
|--------------------------------------------------------------------------
|
| Limites appliquees par le serveur (jamais seulement par le navigateur).
| Les tailles sont en kilo-octets. Rester sous upload_max_filesize et
| post_max_size de php.ini (40 Mo avec XAMPP par defaut).
|
*/

return [
    // Delai pendant lequel l'auteur peut modifier son message (minutes).
    'modification_minutes' => (int) env('MESSAGERIE_MODIFICATION_MINUTES', 15),

    // Messages renvoyes par page d'historique.
    'par_page' => 30,

    'texte_max' => 3000,

    'images' => [
        'max_fichiers' => 6,
        'taille_max_ko' => (int) env('MESSAGERIE_IMAGE_MAX_KO', 8192),
        'mimes' => ['image/jpeg', 'image/png', 'image/webp'],
        'extensions' => ['jpg', 'jpeg', 'png', 'webp'],
    ],

    'video' => [
        'taille_max_ko' => (int) env('MESSAGERIE_VIDEO_MAX_KO', 30720),
        'duree_max_secondes' => (int) env('MESSAGERIE_VIDEO_MAX_SECONDES', 180),
        'mimes' => ['video/mp4', 'video/webm', 'video/quicktime'],
        'extensions' => ['mp4', 'webm', 'mov'],
    ],

    'audio' => [
        'taille_max_ko' => (int) env('MESSAGERIE_AUDIO_MAX_KO', 10240),
        'duree_max_secondes' => (int) env('MESSAGERIE_AUDIO_MAX_SECONDES', 300),
        // Le navigateur enregistre en WebM/Opus (Chrome, Firefox) ou en MP4/AAC
        // (Safari) ; finfo reconnait souvent un WebM audio comme video/webm.
        'mimes' => ['audio/webm', 'audio/ogg', 'audio/mp4', 'audio/x-m4a', 'audio/mpeg', 'audio/aac', 'video/webm', 'video/mp4'],
        'extensions' => ['webm', 'ogg', 'oga', 'm4a', 'mp4', 'mp3', 'aac'],
    ],

    // Appels audio (WebRTC). STUN public par defaut ; TURN a renseigner pour
    // les reseaux mobiles et les box restrictives.
    'appels' => [
        'sonnerie_secondes' => 45,
        'stun' => array_values(array_filter(explode(',', (string) env('WEBRTC_STUN_URLS', 'stun:stun.l.google.com:19302,stun:stun1.l.google.com:19302')))),
        'turn' => [
            'urls' => array_values(array_filter(explode(',', (string) env('WEBRTC_TURN_URLS', '')))),
            'username' => env('WEBRTC_TURN_USERNAME'),
            'credential' => env('WEBRTC_TURN_CREDENTIAL'),
        ],
    ],
];
