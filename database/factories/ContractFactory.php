<?php

namespace Database\Factories;

use App\Enums\BillingMode;
use App\Enums\ContractStatus;
use App\Enums\HolidayPolicy;
use App\Models\Contract;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Da usare dentro $tenant->execute(), con ->for($site).
 *
 * @extends Factory<Contract>
 */
class ContractFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => now()->format('Y').'/'.fake()->unique()->numerify('9##'),
            'billing_mode' => BillingMode::Fixed,
            'monthly_fee' => fake()->randomElement([350, 450, 600, 900]),
            'starts_on' => now()->startOfMonth(),
            'auto_renew' => true,
            'holiday_policy' => HolidayPolicy::Skip,
        ];
    }

    public function active(): static
    {
        return $this->state(['status' => ContractStatus::Active, 'activated_at' => now()]);
    }
}
