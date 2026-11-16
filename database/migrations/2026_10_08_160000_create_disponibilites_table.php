<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disponibilites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prestataire_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('jour_semaine');
            $table->boolean('ouvert')->default(false);
            $table->time('heure_debut')->nullable();
            $table->time('heure_fin')->nullable();
            $table->timestamps();

            $table->unique(['prestataire_id', 'jour_semaine']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disponibilites');
    }
};
