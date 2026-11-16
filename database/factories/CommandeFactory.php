<?php

namespace Database\Factories;

use App\Models\Commande;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Commande>
 */
class CommandeFactory extends Factory
{
    protected $model = Commande::class;

    public function definition(): array
    {
        $amount = fake()->numberBetween(1500, 50000);
        $travelFee = fake()->numberBetween(0, 5000);

        return [
            'client_id' => User::factory()->state(['role' => 'client']),
            'prestataire_id' => User::factory()->state(['role' => 'prestataire']),
            'nom_service' => fake()->words(2, true),
            'montant' => $amount,
            'frais_deplacement' => $travelFee,
            'montant_total' => $amount + $travelFee,
            'commission_plateforme' => 0,
            'date_rendez_vous' => fake()->dateTimeBetween('now', '+1 month'),
            'statut' => 'en_attente',
        ];
    }
}
