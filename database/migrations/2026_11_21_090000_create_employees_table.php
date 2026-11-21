<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Employes du salon (spec §8).
 *
 * Un salon (professionnel) peut employer plusieurs personnes. Chaque employe
 * porte :
 *
 *  - un nom ;
 *  - une photo ;
 *  - un role (barbier, coiffeur, coiffeuse…) ;
 *  - les prestations pour lesquelles il est autorise (pivot
 *    `employee_services`) ;
 *  - un statut (actif / inactif).
 *
 * L'employe peut disposer d'un compte de connexion : `user_id` relie la fiche
 * employe a un compte `users` de role `employe`. La colonne reste nullable :
 * un employe peut exister sans compte (le professionnel le declare, le
 * compte est cree plus tard).
 *
 * La commande peut designer l'employe qui realise la prestation (§13).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            // Le professionnel qui emploie la personne.
            $table->foreignId('prestataire_id')->constrained('users')->cascadeOnDelete();
            // Compte de connexion de l'employe (role `employe`), facultatif.
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('nom');
            // Role occupe au salon (barbier, coiffeur, coiffeuse…).
            $table->string('poste', 80);
            $table->string('telephone', 30)->nullable();
            $table->string('photo')->nullable();
            $table->string('statut', 20)->default('actif');
            $table->timestamps();

            // Un employe appartient a un seul professionnel.
            $table->index('prestataire_id');
            // Un compte de connexion ne peut servir que d'un employe.
            $table->unique('user_id');
        });

        // Prestations autorisees pour un employe (« prestations autorisees »
        // de la spec §8).
        Schema::create('employee_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->timestamps();

            // Une prestation n'est autorisee qu'une fois par employe.
            $table->unique(['employee_id', 'service_id']);
            $table->index('service_id');
        });

        // Employe designe pour la commande (§13). Nullable : les commandes
        // creees avant cette feature restent valides.
        Schema::table('commandes', function (Blueprint $table) {
            $table->foreignId('employee_id')->nullable()->after('prestataire_id')
                ->constrained('employees')->nullOnDelete();
            $table->index('employee_id');
        });
    }

    public function down(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->dropForeign(['employee_id']);
            $table->dropIndex(['employee_id']);
            $table->dropColumn('employee_id');
        });

        Schema::dropIfExists('employee_services');
        Schema::dropIfExists('employees');
    }
};
