<?php

namespace Database\Factories;

use App\Models\Commande;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    protected $model = Review::class;

    public function definition(): array
    {
        $booking = Commande::factory();

        return [
            'commande_id' => $booking,
            'client_id' => User::factory()->state(['role' => 'client']),
            'prestataire_id' => User::factory()->state(['role' => 'prestataire']),
            'note' => fake()->numberBetween(1, 5),
            'commentaire' => fake()->sentence(),
            'photo' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Review $review): void {
            $review->update([
                'client_id' => $review->commande->client_id,
                'prestataire_id' => $review->commande->prestataire_id,
            ]);
        });
    }
}
