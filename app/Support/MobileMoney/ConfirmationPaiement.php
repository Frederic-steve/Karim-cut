<?php

namespace App\Support\MobileMoney;

/**
 * Confirmation d'un paiement, telle que l'a envoyee le fournisseur.
 */
final class ConfirmationPaiement
{
    public function __construct(
        /** Notre reference, transmise au fournisseur a la demande. */
        public readonly string $reference,
        public readonly bool $reussi,
        /** Montant reellement percu, en FCFA. */
        public readonly int $montant,
        public readonly ?string $referenceFournisseur = null,
    ) {}
}
