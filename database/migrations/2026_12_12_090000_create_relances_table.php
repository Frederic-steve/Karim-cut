<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Relances de rendez-vous envoyees par le professionnel.
 *
 * Une relance est la trace d'un rappel adresse au client pour un rendez-vous
 * a venir (spec §16 « rappel », §38 « notifications intelligentes »).
 *
 * La table est strictement additive : aucune donnee existante n'est modifiee,
 * supprimee ni recalculee.
 *
 * - `commande_id` : la reservation concernee ;
 * - `prestataire_id` et `client_id` : les deux interlocuteurs, denormalises
 *   pour que l'historique reste lisible meme si la commande change ;
 * - `date_rendez_vous` : la date du rendez-vous, figee au moment de l'envoi ;
 * - `message` : le texte reellement adresse au client. Il est compose par le
 *   serveur (date, prestation, prix, salon) et peut etre complete par un
 *   message libre du professionnel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commande_id')->constrained('commandes')->cascadeOnDelete();
            $table->foreignId('prestataire_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            // Date du rendez-vous rappele, figee a l'envoi.
            $table->date('date_rendez_vous');
            // Texte effectivement adresse au client.
            $table->text('message');
            $table->timestamps();

            $table->index(['commande_id', 'created_at']);
            $table->index(['prestataire_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relances');
    }
};
