<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        return [
            'prestataire_id' => User::factory()->state(['role' => 'prestataire']),
            'user_id' => null,
            'nom' => fake()->name(),
            'poste' => fake()->randomElement(['Barbier', 'Coiffeur', 'Coiffeuse']),
            'telephone' => fake()->optional()->phoneNumber(),
            'photo' => null,
            'statut' => Employee::STATUTS[0],
        ];
    }

    /**
     * Employe rattache a un compte de connexion de role `employe`.
     */
    public function avecCompte(): static
    {
        return $this->state(fn () => [
            'user_id' => User::factory()->state(['role' => 'employe']),
        ]);
    }
}
