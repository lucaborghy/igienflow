<?php

namespace Database\Factories;

use App\Models\ClientContact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Da usare dentro $tenant->execute(), con ->for($client).
 *
 * @extends Factory<ClientContact>
 */
class ClientContactFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'role' => fake()->randomElement(['Amministratore', 'Facility manager', 'Responsabile ufficio']),
            'email' => fake()->safeEmail(),
            'phone' => fake()->numerify('3## #######'),
            'is_primary' => false,
        ];
    }

    public function primary(): static
    {
        return $this->state(['is_primary' => true]);
    }
}
