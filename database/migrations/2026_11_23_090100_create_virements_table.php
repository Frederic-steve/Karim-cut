<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reversements des montants nets vers les professionnels.
 *
 * Un reversement est l'ordre de transfert du montant net d'un paiement
 * collecte par la plateforme vers le compte Mobile Money du professionnel.
 *
 * La table est declarative et tracee : les API marchandes MTN / Orange Money
 * ne sont pas connectees, le transfert est donc execute manuellement depuis le
 * compte collecteur puis confirme (`a_virer` -> `vire`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('virements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paiement_id')->unique()->constrained('paiements')->cascadeOnDelete();
            $table->foreignId('prestataire_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('montant', 10, 2);
            $table->decimal('commission', 10, 2)->default(0);
            $table->string('numero_destinataire', 30)->nullable();
            $table->string('statut')->default('a_virer');
            $table->string('reference')->nullable();
            $table->timestamp('date_virement')->nullable();
            $table->timestamps();

            $table->index(['prestataire_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('virements');
    }
};
