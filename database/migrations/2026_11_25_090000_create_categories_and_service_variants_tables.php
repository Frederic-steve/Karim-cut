<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Categories et variantes de prestations (spec §6, §7).
 *
 * §6 : chaque prestation porte une categorie (taxonomie globale de la
 * plateforme, geree par le Super Admin) et un statut actif / inactif.
 * §7 : une prestation peut proposer plusieurs variantes (taille, longueur,
 * complexite), chacune avec son propre prix et sa propre duree.
 *
 * La migration est strictement additive :
 *
 *  - deux tables nouvelles (`categories`, `service_variants`) ;
 *  - deux colonnes sur `services` (`category_id`, `statut`), l'une nullable
 *    et l'autre having une valeur par defaut : les prestations existantes
 *    restent actives et sans categorie ;
 *  - deux colonnes sur `commandes` (`service_variant_id`, `nom_variante`),
 *    la seconde fige le libelle de la variante retenue a l'instant de la
 *    reservation, comme `nom_service` fige le nom de la prestation.
 *
 * Aucune donnee existante n'est modifiee, supprimee ni recalculee.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 100)->unique();
            $table->text('description')->nullable();
            $table->boolean('actif')->default(true);
            // Ordre d'affichage dans les listes et les filtres.
            $table->unsignedInteger('ordre')->default(0);
            $table->timestamps();
        });

        Schema::create('service_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->string('nom', 120);
            $table->text('description')->nullable();
            $table->decimal('prix', 10, 2);
            $table->unsignedInteger('duree_minutes');
            $table->boolean('actif')->default(true);
            $table->timestamps();

            // Une prestation ne peut pas proposer deux variantes de meme nom.
            $table->unique(['service_id', 'nom']);
            $table->index('service_id');
        });

        Schema::table('services', function (Blueprint $table) {
            // Categorie de la prestation (taxonomie globale).
            $table->foreignId('category_id')->nullable()->after('type_service')
                ->constrained('categories')->nullOnDelete();
            // Statut actif / inactif (spec §6) : une prestation inactive
            // reste dans le catalogue du professionnel mais n'est plus
            // proposee aux clients.
            $table->string('statut', 20)->default('actif')->after('category_id');
            $table->index('category_id');
        });

        Schema::table('commandes', function (Blueprint $table) {
            // Variante reservee (spec §7) : nullable, les commandes anterieures
            // a cette evolution restent valides.
            $table->foreignId('service_variant_id')->nullable()->after('service_id')
                ->constrained('service_variants')->nullOnDelete();
            // Libelle fige au moment de la reservation : l'historique reste
            // lisible meme si la variante est ensuite renommee ou retiree.
            $table->string('nom_variante', 120)->nullable()->after('nom_service');
            $table->index('service_variant_id');
        });

        $this->contrainteStatutService();
    }

    public function down(): void
    {
        $this->supprimerContrainteStatutService();

        Schema::table('commandes', function (Blueprint $table) {
            $table->dropForeign(['service_variant_id']);
            $table->dropIndex(['service_variant_id']);
            $table->dropColumn(['service_variant_id', 'nom_variante']);
        });

        Schema::table('services', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropIndex(['category_id']);
            $table->dropColumn(['category_id', 'statut']);
        });

        Schema::dropIfExists('service_variants');
        Schema::dropIfExists('categories');
    }

    /**
     * Contrainte CHECK sur `services.statut` (MySQL / MariaDB uniquement).
     *
     * SQLite n'autorise pas l'ajout d'une contrainte a une table
     * existante : la base de test s'en passe, la regle est verifiee au
     * niveau applicatif.
     */
    private function contrainteStatutService(): void
    {
        if (! $this->contraintesSupportees()) {
            return;
        }

        $nom = 'chk_services_statut';

        if ($this->contrainteExiste($nom)) {
            return;
        }

        $invalides = DB::table('services')
            ->whereNotNull('statut')
            ->whereNotIn('statut', ['actif', 'inactif'])
            ->count();

        if ($invalides > 0) {
            // Aucune donnee n'est corrigee : la contrainte est postponee.
            Log::warning("Contrainte services.statut non ajoutee : {$invalides} ligne(s) hors nomenclature.");

            return;
        }

        DB::statement(
            "ALTER TABLE `services` ADD CONSTRAINT `{$nom}` CHECK (`statut` IN ('actif', 'inactif'))"
        );
    }

    private function supprimerContrainteStatutService(): void
    {
        if (! $this->contraintesSupportees()) {
            return;
        }

        $nom = 'chk_services_statut';

        if (! $this->contrainteExiste($nom)) {
            return;
        }

        DB::statement("ALTER TABLE `services` DROP CONSTRAINT `{$nom}`");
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
};
