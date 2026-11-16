<?php

namespace Database\Factories;

use App\Models\Paiement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Paiement>
 */
class PaiementFactory extends Factory
{
    protected $model = Paiement::class;

    public function definition(): array
    {
        $amount = fake()->numberBetween(1500, 50000);
        $commission = round($amount * 0.05, 2);

        return [
            'commande_id' => null,
            'client_id' => User::factory()->state(['role' => 'client']),
            'prestataire_id' => User::factory()->state(['role' => 'prestataire']),
            'montant' => $amount,
            'commission' => $commission,
            'montant_net' => $amount - $commission,
            'moyen_paiement' => fake()->randomElement(['mobile_money', 'cash']),
            'statut' => 'en_attente',
            'reference' => 'KC-' . fake()->unique()->numerify('########'),
        ];
    }
}
