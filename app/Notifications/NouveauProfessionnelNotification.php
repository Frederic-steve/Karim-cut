<?php

namespace App\Notifications;

class NouveauProfessionnelNotification extends KcNotification
{
    /**
     * Le super administrateur est prevenu par la cloche ET par e-mail.
     */
    protected bool $avecEmail = true;

    public function __construct(
        public string $professionnelNom,
        public string $professionnelEmail,
        public string $metier,
        public ?string $ville,
        public int $professionnelId,
    ) {}

    protected function payload(): array
    {
        return [
            'title' => 'Nouveau professionnel à vérifier',
            'message' => sprintf(
                '%s (%s) vient de créer un compte professionnel. Consultez sa fiche avant de valider le profil.',
                $this->professionnelNom,
                $this->metier,
            ),
            'type' => 'professionnel',
            'url' => route('super-admin.professionnels.show', $this->professionnelId, absolute: false),
        ];
    }

    protected function emailPayload(): array
    {
        return [
            'subject' => 'Nouveau professionnel à vérifier — KARIM CUT',
            'greeting' => 'Bonjour,',
            'message' => 'Un nouveau professionnel vient de créer un compte sur la plateforme.',
            'lines' => [
                'Professionnel : '.$this->professionnelNom,
                'Métier : '.$this->metier,
                'E-mail : '.$this->professionnelEmail,
                'Ville : '.($this->ville ?: 'non renseignée'),
            ],
            'action_text' => 'Consulter la fiche',
            'action_url' => route('super-admin.professionnels.show', $this->professionnelId),
        ];
    }
}
