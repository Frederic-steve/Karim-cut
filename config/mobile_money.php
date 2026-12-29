<?php

/*
|--------------------------------------------------------------------------
| Paiement automatique des abonnements par Mobile Money
|--------------------------------------------------------------------------
|
| Le parcours est construit mais reste desactive tant qu'aucun compte
| marchand n'est branche. Desactive, la page d'abonnement garde le parcours
| manuel : transfert vers le numero de la plateforme, reference saisie par
| le professionnel, validation par le Super Admin.
|
| Pour l'activer :
|   1. ouvrir un compte marchand chez un agregateur (MTN MoMo API,
|      Orange Money Web Payment, CinetPay, Campay, Notch Pay...) ;
|   2. ecrire la classe de la passerelle (App\Contracts\PasserelleMobileMoney)
|      et la declarer dans `passerelles` ;
|   3. renseigner les variables MOBILE_MONEY_* dans le fichier .env.
|
| Les cles du compte marchand ne sont jamais ecrites dans le code.
|
*/

return [
    'actif' => (bool) env('MOBILE_MONEY_ACTIF', false),

    // Nom de la passerelle utilisee, parmi les cles de `passerelles`.
    'fournisseur' => env('MOBILE_MONEY_FOURNISSEUR'),

    // Passerelles disponibles : nom => classe implementant
    // App\Contracts\PasserelleMobileMoney. Aucune n'est livree.
    'passerelles' => [],

    // Cles du compte marchand, lues par la passerelle.
    'cle_api' => env('MOBILE_MONEY_CLE_API'),
    'secret_api' => env('MOBILE_MONEY_SECRET_API'),
    'secret_notification' => env('MOBILE_MONEY_SECRET_NOTIFICATION'),

    // Operateurs proposes au professionnel.
    'operateurs' => ['mtn_momo', 'orange_money'],
];
