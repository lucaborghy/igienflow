<?php

namespace Database\Factories;

use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Da usare dentro $tenant->execute(), con ->for($client).
 *
 * @extends Factory<Site>
 */
class SiteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Sede centrale', 'Uffici', 'Magazzino', 'Filiale']).' '.fake()->unique()->numberBetween(1, 9999),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'postal_code' => fake()->numerify('#####'),
            'province' => strtoupper(fake()->lexify('??')),
            'access_from' => '18:00',
            'access_to' => '22:00',
            'status' => 'active',
        ];
    }

    public function archived(): static
    {
        return $this->state(['status' => 'archived']);
    }
}
