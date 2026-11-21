<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Favoris du client (spec §33).
     *
     * Un client peut mettre un professionnel en favori. La contrainte
     * d'unicite empeche d'ajouter deux fois le meme professionnel, et la
     * suppression du client ou du professionnel supprime le favori.
     */
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('prestataire_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            // Un client ne peut mettre un professionnel en favori qu'une fois.
            $table->unique(['user_id', 'prestataire_id']);
            // Recherche des favoris d'un professionnel (compteur de la fiche).
            $table->index('prestataire_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
