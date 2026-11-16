<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abonnements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prestataire_id')->constrained('users')->cascadeOnDelete();
            $table->string('offre');
            $table->unsignedInteger('montant')->default(0);
            $table->string('statut')->default('en_attente');
            $table->string('moyen_paiement')->nullable();
            $table->string('reference_paiement')->nullable();
            $table->foreignId('valide_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('debut')->nullable();
            $table->timestamp('fin')->nullable();
            $table->timestamps();

            $table->index(['prestataire_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abonnements');
    }
};
