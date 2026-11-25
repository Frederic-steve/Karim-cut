<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\ServiceVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceVariant>
 */
class ServiceVariantFactory extends Factory
{
    protected $model = ServiceVariant::class;

    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'nom' => fake()->unique()->words(2, true),
            'description' => fake()->sentence(),
            'prix' => fake()->numberBetween(1500, 50000),
            'duree_minutes' => fake()->numberBetween(15, 180),
            'actif' => true,
        ];
    }
}
