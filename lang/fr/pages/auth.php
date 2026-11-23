<?php

/**
 * Libelles des pages d'authentification et de profil (francais).
 *
 * La structure est identique a celle de `lang/en/pages/auth.php` : une cle
 * absente en anglais retombe automatiquement sur le francais (valeur de
 * secours). Les cles s'utilisent depuis le front via
 * `t('pages.auth.<domaine>.<cle>')`.
 *
 * Les messages d'erreur de formulaire ne figurent pas ici : ils sont
 * traduits par Laravel (`lang/fr/validation.php`) et transmis tels quels.
 */
return [
    'login' => [
        'page_title' => 'Connexion',
        'eyebrow' => 'Votre espace KARIM CUT',
        'title' => 'Heureux de vous revoir.',
        'subtitle' => 'Connectez-vous pour retrouver vos rendez-vous, vos professionnels favoris et vos prestations.',
        'success_title' => 'C\'est fait',
        'error_title' => 'Connexion impossible',
        'email_label' => 'Adresse e-mail',
        'email_placeholder' => 'vous@exemple.com',
        'password_label' => 'Mot de passe',
        'forgot_password' => 'Mot de passe oublié ?',
        'remember' => 'Rester connecté',
        'secure_access' => 'Accès sécurisé',
        'submit' => 'Se connecter',
        'submitting' => 'Connexion en cours…',
        'no_account' => 'Pas encore de compte ?',
        'create_account' => 'Créer un compte',
    ],

    'register' => [
        'page_title' => 'Créer un compte',
        'eyebrow' => 'Rejoignez KARIM CUT',
        'title' => 'Un compte, votre espace.',
        'subtitle' => 'Choisissez votre profil pour profiter de KARIM CUT ou développer votre activité professionnelle.',
        'error_title' => 'Inscription impossible',
        'legend' => 'Je souhaite créer un compte',
        'client_title' => 'Client',
        'client_description' => 'Réservez vos rendez-vous et suivez vos prestations.',
        'professional_title' => 'Professionnel',
        'professional_description' => 'Présentez votre salon, vos prestations et votre planning.',
        'job_label' => 'Votre métier',
        'job_placeholder' => 'Choisir une spécialité',
        'job_coiffeur' => 'Coiffeur',
        'job_coiffeuse' => 'Coiffeuse',
        'job_barbier' => 'Barbier',
        'job_salon' => 'Salon / professionnel beauté',
        'home_services_label' => 'Je propose aussi des prestations à domicile',
        'name_label' => 'Nom complet',
        'name_placeholder' => 'Ex. Amina Njoya',
        'email_label' => 'Adresse e-mail',
        'email_placeholder' => 'vous@exemple.com',
        'password_label' => 'Mot de passe',
        'password_confirmation_label' => 'Confirmer le mot de passe',
        'submit' => 'Créer mon compte',
        'submitting' => 'Création en cours…',
        'has_account' => 'Vous avez déjà un compte ?',
        'login_link' => 'Se connecter',
    ],

    'forgot_password' => [
        'page_title' => 'Mot de passe oublié',
        'eyebrow' => 'Récupération du compte',
        'title' => 'Mot de passe oublié ?',
        'subtitle' => 'Indiquez votre adresse e-mail : nous vous enverrons un lien pour choisir un nouveau mot de passe.',
        'success_title' => 'E-mail envoyé',
        'error_title' => 'Envoi impossible',
        'email_label' => 'Adresse e-mail',
        'email_placeholder' => 'vous@exemple.com',
        'submit' => 'Envoyer le lien de réinitialisation',
        'submitting' => 'Envoi en cours…',
        'hint' => 'Le lien est valable quelques minutes seulement.',
    ],

    'reset_password' => [
        'page_title' => 'Nouveau mot de passe',
        'eyebrow' => 'Sécurité du compte',
        'title' => 'Choisissez un nouveau mot de passe.',
        'subtitle' => 'Un mot de passe long et unique protège votre compte et vos rendez-vous.',
        'error_title' => 'Réinitialisation impossible',
        'email_label' => 'Adresse e-mail',
        'password_label' => 'Nouveau mot de passe',
        'password_confirmation_label' => 'Confirmer le mot de passe',
        'submit' => 'Réinitialiser le mot de passe',
        'submitting' => 'Enregistrement…',
    ],

    'confirm_password' => [
        'page_title' => 'Confirmation du mot de passe',
        'eyebrow' => 'Zone sécurisée',
        'title' => 'Confirmez votre mot de passe.',
        'subtitle' => 'Cette partie de l\'application est protégée. Merci de confirmer votre mot de passe pour continuer.',
        'error_title' => 'Confirmation impossible',
        'password_label' => 'Mot de passe',
        'submit' => 'Confirmer',
        'submitting' => 'Confirmation…',
    ],

    'verify_email' => [
        'page_title' => 'Vérification de l\'adresse e-mail',
        'eyebrow' => 'Vérification du compte',
        'title' => 'Confirmez votre adresse e-mail.',
        'subtitle' => 'Merci pour votre inscription ! Avant de commencer, cliquez sur le lien que nous venons de vous envoyer pour vérifier votre adresse e-mail. Si vous ne l\'avez pas reçu, nous vous en renvoyons un nouveau.',
        'success_title' => 'Lien de vérification envoyé',
        'success_message' => 'Un nouveau lien de vérification a été envoyé à l\'adresse e-mail fournie lors de l\'inscription.',
        'error_title' => 'Envoi impossible',
        'submit' => 'Renvoyer le lien de vérification',
        'submitting' => 'Envoi en cours…',
        'hint' => 'Pensez à vérifier vos courriers indésirables.',
        'logout' => 'Se déconnecter',
    ],

    'profile' => [
        'page_title' => 'Mon profil',
        'eyebrow' => 'Espace personnel',
        'title' => 'Mon profil',
        'subtitle' => 'Gérez vos informations personnelles, votre mot de passe et la suppression de votre compte.',

        'information_eyebrow' => 'Informations personnelles',
        'information_title' => 'Profil et adresse e-mail',
        'information_subtitle' => 'Mettez à jour les informations de votre compte et votre adresse e-mail.',
        'name_label' => 'Nom complet',
        'email_label' => 'Adresse e-mail',
        'unverified_title' => 'Adresse e-mail non vérifiée',
        'unverified_message' => 'Votre adresse e-mail n\'est pas encore vérifiée.',
        'resend_verification' => 'Cliquez ici pour renvoyer l\'e-mail de vérification.',
        'verification_sent' => 'Un nouveau lien de vérification a été envoyé à votre adresse e-mail.',
        'save' => 'Enregistrer',
        'saving' => 'Enregistrement…',
        'saved' => 'Modifications enregistrées.',

        'security_eyebrow' => 'Sécurité',
        'security_title' => 'Mot de passe',
        'security_subtitle' => 'Utilisez un mot de passe long et aléatoire afin de garder votre compte en sécurité.',
        'current_password_label' => 'Mot de passe actuel',
        'new_password_label' => 'Nouveau mot de passe',
        'new_password_confirmation_label' => 'Confirmer le nouveau mot de passe',
        'password_updated' => 'Mot de passe mis à jour.',

        'danger_eyebrow' => 'Zone sensible',
        'danger_title' => 'Supprimer le compte',
        'danger_subtitle' => 'Une fois votre compte supprimé, toutes vos ressources et vos données seront définitivement effacées. Avant cela, téléchargez les informations que vous souhaitez conserver.',
        'irreversible_title' => 'Action irréversible',
        'irreversible_message' => 'Cette suppression est définitive : vos rendez-vous, vos messages et votre profil seront perdus.',
        'delete_account' => 'Supprimer mon compte',
        'delete_modal_title' => 'Voulez-vous vraiment supprimer votre compte ?',
        'delete_modal_message' => 'Une fois votre compte supprimé, toutes ses ressources et données seront définitivement effacées. Saisissez votre mot de passe pour confirmer la suppression définitive de votre compte.',
        'delete_password_label' => 'Mot de passe',
        'delete_password_placeholder' => 'Votre mot de passe',
        'cancel' => 'Annuler',
        'delete_confirm' => 'Supprimer le compte',
        'deleting' => 'Suppression…',
    ],
];
