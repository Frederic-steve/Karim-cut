<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Canal de collecte d'un paiement.
 *
 * `direct` : le client a paye directement le professionnel (especes,
 * Mobile Money, ...) — c'est le comportement historique.
 *
 * `collecteur` : le client a paye le numero de collecte de la plateforme.
 * Dans ce cas, un reversement (table `virements`) est cree pour le montant
 * net restant au professionnel.
 *
 * La colonne est ajoutee avec la valeur par defaut `direct` : les paiements
 * deja enregistres restent valides et aucune donnee n'est reecrite.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->string('canal')->default('direct')->after('moyen_paiement');
        });
    }

    public function down(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->dropColumn('canal');
        });
    }
};
