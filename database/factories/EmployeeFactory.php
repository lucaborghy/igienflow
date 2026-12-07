<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Da usare dentro $tenant->execute(): tenant_id lo compila BelongsToTenant.
 *
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('3## #######'),
            'weekly_hours' => fake()->randomElement([20, 25, 30, 38, 40]),
            'hired_on' => fake()->dateTimeBetween('-5 years', '-1 month'),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false, 'left_on' => now()->subMonth()]);
    }
}
