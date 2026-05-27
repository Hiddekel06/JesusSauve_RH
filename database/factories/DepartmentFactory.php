<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Louange', 'Accueil', 'Jeunesse', 'Enfants', 'Technique', 'Intercession']),
            'description' => fake()->sentence(),
            'site_id' => Site::factory(),
        ];
    }
}
