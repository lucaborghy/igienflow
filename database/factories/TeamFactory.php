<?php

namespace Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Da usare dentro $tenant->execute().
 *
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Squadra '.fake()->unique()->randomElement(['Nord', 'Sud', 'Est', 'Ovest', 'Centro', 'Mattina', 'Sera', 'Weekend']).' '.fake()->unique()->numberBetween(1, 9999),
            'color' => fake()->randomElement(Team::COLORS),
            'is_active' => true,
        ];
    }
}
