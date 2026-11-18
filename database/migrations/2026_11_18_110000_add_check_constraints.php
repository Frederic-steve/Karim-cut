<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Contraintes CHECK sur les colonnes de statut.
 *
 * La base ne doit jamais contenir un statut hors nomenclature : ces
 * contraintes le garantissent au niveau du SGBD, en plus des listes de
 * constantes exposees par les modeles.
 *
 * Notes :
 *
 *  - SQLite ne permet pas d'ajouter une contrainte CHECK a une table
 *    existante : la migration ne s'applique donc qu'a MySQL/MariaDB, et la
 *    base de test (SQLite) s'en passe. Les tests verifient les memes regles
 *    au niveau applicatif.
 *  - Une contrainte n'est ajoutee que si les donnees existantes la respectent :
 *    aucune donnee n'est supprimee ni corrigee par cette migration.
 */
return new class extends Migration
{
    /**
     * Contraintes a ajouter : table => [colonne, valeurs autorisees].
     *
     * @var array<string, array{0: string, 1: list<string>}>
     */
    private array $contraintes = [
        'users' => ['role', ['client', 'prestataire', 'admin', 'super_admin']],
        'commandes' => ['statut', ['en_attente', 'confirmee', 'refusee', 'annulee', 'terminee', 'no_show']],
        'paiements' => ['statut', ['en_attente', 'payé']],
        'abonnements' => ['statut', ['en_attente', 'actif', 'refuse', 'expire']],
    ];

    public function up(): void
    {
        if (! $this->contraintesSupportees()) {
            return;
        }

        foreach ($this->contraintes as $table => [$colonne, $valeurs]) {
            $nom = "chk_{$table}_{$colonne}";

            if ($this->contrainteExiste($nom) || ! $this->donneesValides($table, $colonne, $valeurs)) {
                continue;
            }

            DB::statement(sprintf(
                'ALTER TABLE `%s` ADD CONSTRAINT `%s` CHECK (`%s` IN (%s))',
                $table,
                $nom,
                $colonne,
                implode(', ', array_map(fn (string $valeur) => "'".$valeur."'", $valeurs)),
            ));
        }
    }

    public function down(): void
    {
        if (! $this->contraintesSupportees()) {
            return;
        }

        foreach ($this->contraintes as $table => [$colonne]) {
            $nom = "chk_{$table}_{$colonne}";

            if (! $this->contrainteExiste($nom)) {
                continue;
            }

            DB::statement(sprintf('ALTER TABLE `%s` DROP CONSTRAINT `%s`', $table, $nom));
        }
    }

    /**
     * Le SGBD courant supporte-t-il l'ajout de contraintes CHECK ?
     */
    private function contraintesSupportees(): bool
    {
        return in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    }

    /**
     * La contrainte existe-t-elle deja ?
     */
    private function contrainteExiste(string $nom): bool
    {
        return DB::selectOne(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = ?',
            [$nom],
        ) !== null;
    }

    /**
     * Aucune donnee existante ne viole-t-elle la contrainte ?
     *
     * @param  list<string>  $valeurs
     */
    private function donneesValides(string $table, string $colonne, array $valeurs): bool
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $colonne)) {
            return false;
        }

        $invalides = DB::table($table)
            ->whereNotNull($colonne)
            ->whereNotIn($colonne, $valeurs)
            ->count();

        if ($invalides > 0) {
            // Les donnees existantes ne sont pas modifiees : la contrainte
            // est simplement postponee.
            $this->warn("Contrainte {$table}.{$colonne} non ajoutee : {$invalides} ligne(s) hors nomenclature.");
        }

        return $invalides === 0;
    }
};
