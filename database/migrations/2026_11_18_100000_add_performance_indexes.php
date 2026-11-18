<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Index de performance et d'integrite.
 *
 * Ces index correspondent aux requetes reellement executees par
 * l'application (filtres de role, planning du professionnel, historique du
 * client, detection de conflits de creneau, listes de paiements et d'avis).
 *
 * L'index unique sur `paiements.commande_id` est une garantie d'integrite :
 * une commande ne peut porter qu'un seul paiement. Les tables ne contiennent
 * pas de doublon a la date de creation de cette migration.
 */
return new class extends Migration
{
    /**
     * Index a creer : table => liste de colonnes.
     *
     * @var array<string, list<string>>
     */
    private array $indexes = [
        'users' => ['role', 'actif', 'created_at'],
        'commandes' => ['prestataire_id', 'client_id', 'date_rendez_vous', 'statut'],
        'paiements' => ['client_id', 'prestataire_id', 'statut'],
        'reviews' => ['client_id', 'prestataire_id'],
        'messages' => ['user_id'],
        'services' => ['prestataire_id', 'type_service'],
    ];

    /**
     * Index composites, dans l'ordre des colonnes utilisees par les requetes.
     *
     * @var array<string, list<list<string>>>
     */
    private array $indexesComposes = [
        'commandes' => [
            ['prestataire_id', 'statut', 'date_rendez_vous'],
            ['client_id', 'created_at'],
        ],
        'paiements' => [
            ['prestataire_id', 'statut'],
        ],
        'messages' => [
            ['user_id', 'lu_le'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $colonnes) {
            foreach ($colonnes as $colonne) {
                $this->ajouterIndex($table, [$colonne]);
            }
        }

        foreach ($this->indexesComposes as $table => $listes) {
            foreach ($listes as $colonnes) {
                $this->ajouterIndex($table, $colonnes);
            }
        }

        // Une commande ne peut porter qu'un seul paiement.
        $this->ajouterIndex('paiements', ['commande_id'], 'unique');
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $colonnes) {
            foreach ($colonnes as $colonne) {
                $this->supprimerIndex($table, [$colonne]);
            }
        }

        foreach ($this->indexesComposes as $table => $listes) {
            foreach ($listes as $colonnes) {
                $this->supprimerIndex($table, $colonnes);
            }
        }

        $this->supprimerIndex('paiements', ['commande_id'], 'unique');
    }

    /**
     * Cree un index s'il n'existe pas deja.
     *
     * @param  list<string>  $colonnes
     */
    private function ajouterIndex(string $table, array $colonnes, string $type = ''): void
    {
        if (! $this->colonnesDisponibles($table, $colonnes) || $this->existeDeja($table, $colonnes, $type)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($colonnes, $type) {
            if ($type === 'unique') {
                $blueprint->unique($colonnes);
            } else {
                $blueprint->index($colonnes);
            }
        });
    }

    /**
     * Supprime un index s'il existe.
     *
     * @param  list<string>  $colonnes
     */
    private function supprimerIndex(string $table, array $colonnes, string $type = ''): void
    {
        if (! $this->colonnesDisponibles($table, $colonnes) || ! $this->existeDeja($table, $colonnes, $type)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($colonnes, $type) {
            if ($type === 'unique') {
                $blueprint->dropUnique($colonnes);
            } else {
                $blueprint->dropIndex($colonnes);
            }
        });
    }

    /**
     * Toutes les colonnes de l'index existent-elles dans la table ?
     *
     * @param  list<string>  $colonnes
     */
    private function colonnesDisponibles(string $table, array $colonnes): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        foreach ($colonnes as $colonne) {
            if (! Schema::hasColumn($table, $colonne)) {
                return false;
            }
        }

        return true;
    }

    /**
     * L'index existe-t-il deja ?
     *
     * @param  list<string>  $colonnes
     */
    private function existeDeja(string $table, array $colonnes, string $type = ''): bool
    {
        $nom = $table.'_'.implode('_', $colonnes).($type === 'unique' ? '_unique' : '_index');

        return Schema::hasIndex($table, $nom);
    }
};
