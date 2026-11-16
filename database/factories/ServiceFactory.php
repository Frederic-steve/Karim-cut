<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    public function definition(): array
    {
        return [
            'prestataire_id' => User::factory()->state(['role' => 'prestataire']),
            'nom_service' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'prix' => fake()->numberBetween(1500, 50000),
            'duree_minutes' => fake()->numberBetween(15, 180),
            'type_service' => fake()->randomElement(['salon', 'domicile']),
        ];
    }
}
