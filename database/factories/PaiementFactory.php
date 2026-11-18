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
        // Les montants de la plateforme sont exprimes en FCFA entiers : la
        // commission est donc arrondie a l'entier, comme le fait
        // l'application (voir PaiementController::store).
        $amount = fake()->numberBetween(1500, 50000);
        $commission = (int) round($amount * 0.05);

        return [
            'commande_id' => null,
            'client_id' => User::factory()->state(['role' => 'client']),
            'prestataire_id' => User::factory()->state(['role' => 'prestataire']),
            'montant' => $amount,
            'commission' => $commission,
            'montant_net' => $amount - $commission,
            'moyen_paiement' => fake()->randomElement(['mobile_money', 'cash']),
            'statut' => Paiement::STATUT_EN_ATTENTE,
            'reference' => 'KC-' . fake()->unique()->numerify('########'),
        ];
    }
}
