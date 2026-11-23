<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reference de la transaction Mobile Money declaree par le client.
 *
 * Lorsqu'un client regle via le numero collecteur de la plateforme, il
 * declare le code de transaction de son operateur : cette reference permet
 * a l'administration de rapprocher le reglement avec le releve du compte
 * collecteur. Elle est propre a chaque paiement et reste nullable pour les
 * paiements directs (especes, virement...).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->string('reference_transaction', 120)->nullable()->after('reference');
        });
    }

    public function down(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->dropColumn('reference_transaction');
        });
    }
};
