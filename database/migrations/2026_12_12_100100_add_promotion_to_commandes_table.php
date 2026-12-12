<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Promotion appliquee a une commande (spec §26, §31).
 *
 * Deux colonnes suffisent a rendre la remise traçable :
 *
 * - `promotion_id` : la promotion utilisee, nullable (les commandes anterieures
 *   n'en portent aucune) ;
 * - `remise` : le montant accorde en FCFA. La colonne vaut 0 par defaut : une
 *   commande sans promotion porte donc une remise nulle.
 *
 * Le montant total de la commande tient deja compte de la remise (il est
 * recalcule par le serveur au moment de la reservation) : ces colonnes
 * expliquent *pourquoi* il est inferieur au prix du catalogue, sans jamais le
 * recalculer a la lecture.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->foreignId('promotion_id')
                ->nullable()
                ->after('service_variant_id')
                ->constrained('promotions')
                ->nullOnDelete();

            // Remise accordee en FCFA.
            $table->decimal('remise', 10, 2)->default(0)->after('montant_total');
        });
    }

    public function down(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promotion_id');
            $table->dropColumn('remise');
        });
    }
};
