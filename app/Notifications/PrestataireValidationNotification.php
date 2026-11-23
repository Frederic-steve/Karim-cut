<?php

namespace App\Notifications;

class PrestataireValidationNotification extends KcNotification
{
    /**
     * Le professionnel est prevenu par la cloche ET par e-mail.
     */
    protected bool $avecEmail = true;

    public function __construct(
        public bool $valide,
    ) {}

    protected function payload(): array
    {
        return $this->valide
            ? [
                'title' => 'Profil validé',
                'message' => 'Votre fiche de salon est validée : vos prestations et votre vitrine publique sont désormais visibles par les clients.',
                'type' => 'validation',
                'url' => route('prestataire.dashboard', absolute: false),
            ]
            : [
                'title' => 'Profil non validé',
                'message' => "Votre fiche de salon n'a pas été validée. Complétez les informations manquantes et contactez l'administration pour connaître le motif.",
                'type' => 'validation',
                'url' => route('prestataire.profil.edit', absolute: false),
            ];
    }

    protected function emailPayload(): array
    {
        return [
            'subject' => $this->valide
                ? 'Votre profil KARIM CUT est validé'
                : "Votre profil KARIM CUT n'a pas été validé",
            'greeting' => 'Bonjour,',
            'message' => $this->valide
                ? "L'administration de la plateforme a validé votre fiche de salon."
                : "L'administration de la plateforme n'a pas validé votre fiche de salon.",
            'lines' => $this->valide
                ? [
                    'Vos prestations et votre vitrine publique sont désormais visibles par les clients.',
                    'Vous pouvez gérer vos demandes et vos rendez-vous depuis votre espace professionnel.',
                ]
                : [
                    "Votre fiche n'est pas encore visible par les clients.",
                    'Complétez les informations manquantes (coordonnées, ville, prestations) puis contactez l\'administration.',
                ],
            'action_text' => 'Accéder à mon espace',
            'action_url' => route('prestataire.dashboard'),
        ];
    }
}
