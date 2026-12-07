<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'vat_number' => fake()->numerify('###########'),
            'email' => fake()->unique()->companyEmail(),
            'city' => fake()->city(),
            'status' => 'active',
        ];
    }

    public function trial(): static
    {
        return $this->state(['status' => 'trial', 'trial_ends_at' => now()->addDays(30)]);
    }

    public function readOnly(): static
    {
        return $this->state(['status' => 'read_only', 'read_only_since' => now()]);
    }
}
