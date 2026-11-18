<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Details de reservation sur les commandes.
 *
 * `service_id` rattache la commande a la prestation reservee (elle n'etait
 * jusqu'ici stockee que comme texte dans `nom_service`), et `duree_minutes`
 * fige la duree de la prestation au moment de la reservation.
 *
 * Ces deux colonnes permettent de detecter les conflits de creneau : on sait
 * desormais quelle duree chaque rendez-vous occupe dans la journee du
 * professionnel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->foreignId('service_id')
                ->nullable()
                ->after('prestataire_id')
                ->constrained('services')
                ->nullOnDelete();

            $table->unsignedInteger('duree_minutes')->nullable()->after('nom_service');

            // Taux de commission fige au moment de la reservation : un
            // changement ulterieur du taux global ne doit pas reecrire
            // l'historique financier des commandes deja passees.
            $table->decimal('taux_commission', 5, 2)->nullable()->after('commission_plateforme');
        });
    }

    public function down(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('service_id');
            $table->dropColumn(['duree_minutes', 'taux_commission']);
        });
    }
};
