<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ajoute le role `employe` a la nomenclature des roles (spec §18).
 *
 * La contrainte `chk_users_role` (migration `add_check_constraints`) limite
 * `users.role` aux quatre roles d'origine. L'espace employe du salon impose
 * d'y ajouter `employe` : la contrainte est donc supprimee puis recreee avec
 * la nomenclature completee.
 *
 * Aucune donnee n'est supprimee ni modifiee : la contrainte est elargie, ce
 * qui ne peut pas invalider les lignes existantes. Si une ligne portait deja
 * un role hors nomenclature, la recreation est annulee (la table reste alors
 * sans contrainte, et l'application continue de valider les roles).
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private array $roles = ['client', 'prestataire', 'employe', 'admin', 'super_admin'];

    public function up(): void
    {
        if (! $this->contraintesSupportees()) {
            return;
        }

        if (! $this->contrainteExiste('chk_users_role')) {
            $this->creerContrainte();

            return;
        }

        // Les lignes existantes doivent respecter la nomenclature completee,
        // sinon la constraint ne peut pas etre recreee telle quelle.
        if (! $this->donneesValides()) {
            $this->warn('Contrainte chk_users_role non recree : des lignes portent un role hors nomenclature.');

            return;
        }

        DB::statement('ALTER TABLE `users` DROP CONSTRAINT `chk_users_role`');
        $this->creerContrainte();
    }

    public function down(): void
    {
        if (! $this->contraintesSupportees() || ! $this->contrainteExiste('chk_users_role')) {
            return;
        }

        // La contrainte d'origine n'autorisait pas `employe` : elle ne peut
        // pas etre recreee tant qu'un employe existe.
        if (DB::table('users')->where('role', 'employe')->exists()) {
            return;
        }

        DB::statement('ALTER TABLE `users` DROP CONSTRAINT `chk_users_role`');
        DB::statement(sprintf(
            'ALTER TABLE `users` ADD CONSTRAINT `chk_users_role` CHECK (`role` IN (%s))',
            implode(', ', array_map(fn (string $role) => "'".$role."'", ['client', 'prestataire', 'admin', 'super_admin'])),
        ));
    }

    private function creerContrainte(): void
    {
        DB::statement(sprintf(
            'ALTER TABLE `users` ADD CONSTRAINT `chk_users_role` CHECK (`role` IN (%s))',
            implode(', ', array_map(fn (string $role) => "'".$role."'", $this->roles)),
        ));
    }

    private function contraintesSupportees(): bool
    {
        return in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    }

    private function contrainteExiste(string $nom): bool
    {
        return DB::selectOne(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = ?',
            [$nom],
        ) !== null;
    }

    private function donneesValides(): bool
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'role')) {
            return false;
        }

        return DB::table('users')->whereNotNull('role')->whereNotIn('role', $this->roles)->count() === 0;
    }
};
