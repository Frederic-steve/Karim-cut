<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prestataires_profiles', function (Blueprint $table) {
            $table->string('type_professionnel')->nullable()->after('nom_salon');
        });

        Schema::table('commandes', function (Blueprint $table) {
            $table->string('lieu_prestation')->default('salon')->after('nom_service');
            $table->text('adresse_rendez_vous')->nullable()->after('lieu_prestation');
        });
    }

    public function down(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->dropColumn(['lieu_prestation', 'adresse_rendez_vous']);
        });

        Schema::table('prestataires_profiles', function (Blueprint $table) {
            $table->dropColumn('type_professionnel');
        });
    }
};
