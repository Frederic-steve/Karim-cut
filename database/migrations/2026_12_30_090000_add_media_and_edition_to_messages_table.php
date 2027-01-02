<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Messagerie : type de message, modification, anti-doublon, pieces jointes,
 * conversations epinglees et appels audio.
 *
 * Migration additive : colonnes et tables nouvelles. La seule modification
 * d'une colonne existante rend `messages.contenu` facultatif (un message
 * vocal ou une photo peut n'avoir aucun texte) ; aucune donnee n'est perdue.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->text('contenu')->nullable()->change();
            $table->string('type', 10)->default('texte')->after('user_id');
            $table->timestamp('modifie_le')->nullable()->after('lu_le');
            $table->uuid('client_uuid')->nullable()->after('modifie_le');
            $table->unique(['user_id', 'client_uuid']);
        });

        Schema::create('message_pieces_jointes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('messages')->cascadeOnDelete();
            $table->string('type', 10);
            $table->string('chemin');
            $table->string('mime', 100);
            $table->unsignedInteger('taille');
            $table->unsignedInteger('duree_secondes')->nullable();
            $table->unsignedSmallInteger('largeur')->nullable();
            $table->unsignedSmallInteger('hauteur')->nullable();
            $table->string('nom_original', 190)->nullable();
            $table->timestamps();
        });

        Schema::create('conversations_epinglees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('commande_id')->constrained('commandes')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'commande_id']);
        });

        Schema::create('appels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commande_id')->constrained('commandes')->cascadeOnDelete();
            $table->foreignId('appelant_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('appele_id')->constrained('users')->cascadeOnDelete();
            $table->string('statut', 12)->default('sonne')->index();
            $table->timestamp('decroche_le')->nullable();
            $table->timestamp('termine_le')->nullable();
            $table->unsignedInteger('duree_secondes')->nullable();
            $table->timestamps();
            $table->index(['appele_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appels');
        Schema::dropIfExists('conversations_epinglees');
        Schema::dropIfExists('message_pieces_jointes');

        Schema::table('messages', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'client_uuid']);
            $table->dropColumn(['type', 'modifie_le', 'client_uuid']);
        });
    }
};
