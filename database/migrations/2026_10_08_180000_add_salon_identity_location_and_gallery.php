<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prestataires_profiles', function (Blueprint $table) {
            $table->string('ville')->nullable()->after('type_professionnel');
            $table->string('quartier')->nullable()->after('ville');
            $table->string('adresse_salon')->nullable()->after('quartier');
            $table->string('telephone_salon', 30)->nullable()->after('adresse_salon');
            $table->json('photos')->nullable()->after('photo_vitrine');
        });
    }

    public function down(): void
    {
        Schema::table('prestataires_profiles', function (Blueprint $table) {
            $table->dropColumn(['ville', 'quartier', 'adresse_salon', 'telephone_salon', 'photos']);
        });
    }
};
