<?php

namespace App\Contracts;

use App\Models\PaiementAbonnement;
use App\Support\MobileMoney\ConfirmationPaiement;
use App\Support\MobileMoney\PaiementRefuse;
use Illuminate\Http\Request;

/**
 * Passerelle d'un agregateur Mobile Money (MTN MoMo, Orange Money...).
 *
 * Une implementation par fournisseur. Elle est declaree dans
 * `config('mobile_money.passerelles')` et choisie par
 * `MOBILE_MONEY_FOURNISSEUR`.
 */
interface PasserelleMobileMoney
{
    /**
     * Demande le paiement : le professionnel recoit une invite de
     * confirmation sur son telephone. Renvoie la reference du fournisseur.
     *
     * @throws PaiementRefuse si le fournisseur refuse la demande
     */
    public function demanderPaiement(PaiementAbonnement $paiement, string $numero): string;

    /**
     * Lit une notification de confirmation envoyee par le fournisseur.
     *
     * Renvoie null si la notification n'est pas authentique (signature
     * invalide) : elle est alors ignoree.
     */
    public function lireConfirmation(Request $request): ?ConfirmationPaiement;
}
