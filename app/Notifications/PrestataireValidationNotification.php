<?php

namespace App\Notifications;

class PrestataireValidationNotification extends KcNotification
{
    public function __construct(
        public bool $valide,
    ) {
    }

    protected function payload(): array
    {
        return $this->valide
            ? [
                'title' => 'Profil validé',
                'message' => 'Votre fiche de salon est validée : vos prestations et votre vitrine publique sont désormais visibles par les clients.',
                'type' => 'validation',
            ]
            : [
                'title' => 'Profil non validé',
                'message' => "Votre fiche de salon n'a pas été validée. Complétez les informations manquantes et contactez l'administration pour connaître le motif.",
                'type' => 'validation',
            ];
    }
}
