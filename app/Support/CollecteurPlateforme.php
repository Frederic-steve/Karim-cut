<?php

namespace App\Support;

use App\Models\Commande;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Collecteur de paiements de la plateforme.
 *
 * KARIM CUT ne deploie pas d'API marchande MTN / Orange Money : le client
 * transfere lui-meme vers le numero de la plateforme (configure dans les
 * reglages), puis declare son reglement sur la commande. La plateforme
 * preleve sa commission et prepare le reversement du net vers le compte
 * Mobile Money du professionnel (table `virements`).
 *
 * Le transfert effectif vers le professionnel est execute manuellement
 * depuis le compte collecteur, puis trace (« a virer » -> « vire »).
 */
final class CollecteurPlateforme
{
    /** Canal Orange Money. */
    public const CANAL_ORANGE = 'orange_money';

    /** Canal MTN Mobile Money. */
    public const CANAL_MTN = 'mtn_momo';

    /**
     * Canaux de collecte acceptes par le collecteur.
     *
     * @var list<string>
     */
    public const CANAUX = [
        self::CANAL_ORANGE,
        self::CANAL_MTN,
    ];

    /**
     * Canaux de collecte disponibles, avec le numero de la plateforme.
     *
     * Un canal sans numero configure n'est pas propose : le client ne peut
     * pas transferer vers un numero inconnu de la plateforme.
     *
     * @return list<array{value: string, label: string, numero: string}>
     */
    public static function canaux(): array
    {
        $canaux = [];

        foreach (self::CANAUX as $canal) {
            $numero = self::numeroPour($canal);

            if ($numero === null) {
                continue;
            }

            $canaux[] = [
                'value' => $canal,
                'label' => Libelle::moyenPaiement($canal),
                'numero' => $numero,
            ];
        }

        return $canaux;
    }

    /**
     * Numero collecteur de la plateforme pour un canal donne.
     */
    public static function numeroPour(string $canal): ?string
    {
        $numero = match ($canal) {
            self::CANAL_ORANGE => ReglagesPlateforme::numeroOrangeMoney(),
            self::CANAL_MTN => ReglagesPlateforme::numeroMtnMomo(),
            default => null,
        };

        if ($numero === null) {
            return null;
        }

        $numero = ReglagesPlateforme::normaliserNumero($numero);

        return $numero === '' ? null : $numero;
    }

    /**
     * Le canal correspond-il a un numero de collecte configure ?
     */
    public static function estDisponible(string $canal): bool
    {
        return self::numeroPour($canal) !== null;
    }

    /**
     * Compte Mobile Money du professionnel : destination du reversement.
     *
     * Le numero de la fiche du salon est prioritaire, le numero du compte
     * sert de repli. Un professionnel sans numero connu ne bloque pas le
     * paiement : le reversement reste « a virer » et l'administration
     * complete la destination au moment du virement.
     */
    public static function destination(User $prestataire): ?string
    {
        $numero = $prestataire->prestataireProfile?->telephone_salon ?: $prestataire->phone;
        $numero = ReglagesPlateforme::normaliserNumero($numero);

        return $numero === '' ? null : $numero;
    }

    /**
     * Reference du reversement, generee par la plateforme.
     */
    public static function referenceTransfert(Commande $commande): string
    {
        return 'RV-'.str_pad((string) $commande->id, 6, '0', STR_PAD_LEFT).'-'.strtoupper(Str::random(6));
    }
}
