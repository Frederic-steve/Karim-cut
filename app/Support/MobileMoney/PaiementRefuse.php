<?php

namespace App\Support\MobileMoney;

use RuntimeException;

/**
 * Le fournisseur Mobile Money a refuse la demande de paiement.
 */
class PaiementRefuse extends RuntimeException {}
