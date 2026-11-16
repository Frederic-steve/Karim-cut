<?php

namespace Database\Factories;

use App\Models\Abonnement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Abonnement>
 */
class AbonnementFactory extends Factory
{
    protected $model = Abonnement::class;

    public function definition(): array
    {
        return [
            'prestataire_id' => User::factory()->state(['role' => 'prestataire']),
            'offre' => 'basic',
            'montant' => 5000,
            'statut' => 'en_attente',
            'moyen_paiement' => 'orange_money',
            'reference_paiement' => 'PAY-' . fake()->unique()->numerify('########'),
            'valide_par' => null,
            'debut' => null,
            'fin' => null,
        ];
    }
}
