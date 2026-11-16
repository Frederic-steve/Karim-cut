<?php

namespace Database\Factories;

use App\Models\PrestataireProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PrestataireProfile>
 */
class PrestataireProfileFactory extends Factory
{
    protected $model = PrestataireProfile::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => 'prestataire']),
            'nom_salon' => fake()->company(),
            'bio' => fake()->sentence(),
            'photo_vitrine' => null,
            'accepte_domicile' => false,
            'statut_validation' => 'en_attente',
        ];
    }
}
