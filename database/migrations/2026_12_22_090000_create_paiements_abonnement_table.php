<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Suivi des paiements automatiques d'abonnement (Mobile Money).
 *
 * Migration strictement additive : une table neuve, aucune donnee existante
 * touchee. Le numero du professionnel n'est conserve que masque.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paiements_abonnement', function (Blueprint $table) {
            $table->id();
            $table->foreignId('abonnement_id')->constrained('abonnements')->cascadeOnDelete();
            $table->foreignId('prestataire_id')->constrained('users')->cascadeOnDelete();
            $table->string('operateur', 20);
            $table->string('numero_masque', 20);
            $table->unsignedInteger('montant');
            $table->uuid('reference')->unique();
            $table->string('reference_fournisseur', 120)->nullable()->index();
            $table->string('statut', 20)->default('en_attente')->index();
            $table->timestamp('confirme_le')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements_abonnement');
    }
};
