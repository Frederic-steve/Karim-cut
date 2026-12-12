<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Promotions des professionnels (spec §26).
 *
 * La table est strictement additive : aucune donnee existante n'est modifiee,
 * supprimee ni recalculee.
 *
 * - `type` : le mecanisme de la promotion (reduction en pourcentage, reduction
 *   fixe, prestation offerte, promotion sur une periode, offre nouveau client,
 *   offre anniversaire, offre heures creuses) ;
 * - `valeur` : le montant de la reduction, dans l'unite indiquee par
 *   `unite_valeur`. La conversion en francs CFA est toujours faite par le
 *   serveur ;
 * - `unite_valeur` : l'unite de `valeur` (`pourcentage` ou `montant`). Elle
 *   rend la valeur non ambigue : un meme champ porte soit « 20 % », soit
 *   « 2 000 FCFA », jamais les deux ;
 * - `service_id` : la prestation concernee. Facultative : une promotion sans
 *   prestation s'applique a tout le catalogue du professionnel. Elle est
 *   obligatoire pour la prestation offerte ;
 * - `date_debut` / `date_fin` : la periode de validite. Obligatoires pour une
 *   promotion sur une periode ;
 * - `heure_debut` / `heure_fin` et `jours` : la plage horaire et les jours
 *   concernes par l'offre heures creuses ;
 * - `max_utilisations` et `max_utilisations_par_client` : les plafonds. Null
 *   signifie « sans limite » ;
 * - `code` : le code que le client saisit pour l'appliquer. Unique par
 *   professionnel.
 *
 * L'utilisation d'une promotion est tracee dans `promotion_usages` : c'est ce
 * tableau qui permet de compter les usages et de verifier les plafonds.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prestataire_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('titre');
            $table->text('description')->nullable();
            // Pourcentage ou montant en FCFA, selon le type.
            $table->decimal('valeur', 10, 2)->default(0);
            // Unite de `valeur` : `pourcentage` ou `montant`.
            $table->string('unite_valeur', 20)->default('pourcentage');
            // Prestation concernee (facultative, obligatoire pour une prestation offerte).
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            // Periode de validite.
            $table->date('date_debut')->nullable();
            $table->date('date_fin')->nullable();
            // Plage horaire de l'offre heures creuses.
            $table->time('heure_debut')->nullable();
            $table->time('heure_fin')->nullable();
            // Jours concernes (1 = lundi ... 7 = dimanche).
            $table->json('jours')->nullable();
            // Plafonds d'utilisation.
            $table->unsignedInteger('max_utilisations')->nullable();
            $table->unsignedInteger('max_utilisations_par_client')->nullable();
            // Code saisi par le client.
            $table->string('code', 40)->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();

            $table->index(['prestataire_id', 'actif']);
            $table->unique(['prestataire_id', 'code']);
        });

        // Traces d'utilisation : une ligne par reservation ayant applique la
        // promotion. Elles permettent de verifier les plafonds et de mesurer
        // l'effet reel d'une promotion.
        Schema::create('promotion_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_id')->constrained('promotions')->cascadeOnDelete();
            $table->foreignId('commande_id')->constrained('commandes')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            // Remise effectivement accordee, en FCFA.
            $table->decimal('remise', 10, 2)->default(0);
            $table->timestamps();

            $table->index(['promotion_id', 'client_id']);
            $table->index(['commande_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_usages');
        Schema::dropIfExists('promotions');
    }
};
