<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Illustration d'une prestation.
     *
     * Chaque prestation peut porter une image d'illustration (photo du
     * resultat attendu, de la coiffure, du soin...). Le chemin est relatif au
     * disque `public`, comme les photos de la fiche du salon.
     *
     * Migration additive : la colonne est nullable, les prestations existantes
     * ne sont pas modifiees.
     */
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('image')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn('image');
        });
    }
};
