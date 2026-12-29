<?php

namespace App\Notifications;

use App\Support\Libelle;

/**
 * Envoyee au professionnel lorsque l'administration modifie son abonnement.
 *
 * Deux gestes sont couverts : la prolongation de la formule en cours et le
 * changement de formule. Le texte est enregistre en francais et retraduit a
 * la lecture (cles `title_key` / `message_key` + `params`).
 */
class AbonnementModifieNotification extends KcNotification
{
    /**
     * Prolongation de la formule en cours.
     */
    public const TYPE_PROLONGATION = 'prolongation';

    /**
     * Changement de formule.
     */
    public const TYPE_FORMULE = 'formule';

    /**
     * Activation apres un paiement automatique confirme.
     */
    public const TYPE_PAIEMENT = 'paiement';

    public function __construct(
        public string $type,
        public string $offre,
        public string $montant,
        public string $echeance,
        public string $url,
    ) {}

    protected function payload(): array
    {
        $cle = match ($this->type) {
            self::TYPE_FORMULE => 'abonnement_formule',
            self::TYPE_PAIEMENT => 'abonnement_paiement',
            default => 'abonnement_prolongation',
        };

        $params = [
            'offre' => $this->offre,
            'montant' => $this->montant,
            'echeance' => $this->echeance,
        ];

        return [
            'title' => Libelle::notifFr('titre.'.$cle, $params, 'Abonnement mis à jour'),
            'message' => Libelle::notifFr(
                'message.'.$cle,
                $params,
                'Votre abonnement « '.$this->offre.' » a été mis à jour par l’administration ('
                    .$this->montant.', échéance le '.$this->echeance.').'
            ),
            'title_key' => 'titre.'.$cle,
            'message_key' => 'message.'.$cle,
            'params' => $params,
            'type' => 'abonnement',
            'url' => $this->url,
        ];
    }
}
