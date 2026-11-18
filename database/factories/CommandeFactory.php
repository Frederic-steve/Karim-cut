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
        $total = $amount + $travelFee;

        // Le taux de commission est fige sur la commande, comme le fait
        // l'application au moment de la reservation (App\Support\ReservationBooking).
        $taux = 5.0;

        return [
            'client_id' => User::factory()->state(['role' => 'client']),
            'prestataire_id' => User::factory()->state(['role' => 'prestataire']),
            'nom_service' => fake()->words(2, true),
            'duree_minutes' => fake()->numberBetween(30, 120),
            'montant' => $amount,
            'frais_deplacement' => $travelFee,
            'montant_total' => $total,
            'commission_plateforme' => (int) round($total * ($taux / 100)),
            'taux_commission' => $taux,
            'date_rendez_vous' => fake()->dateTimeBetween('now', '+1 month'),
            'statut' => Commande::STATUT_EN_ATTENTE,
        ];
    }
}
