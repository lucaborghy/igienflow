<?php

namespace Database\Factories;

use App\Enums\ClientType;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Da usare dentro $tenant->execute(): tenant_id lo compila BelongsToTenant.
 *
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => ClientType::Company,
            'name' => fake()->unique()->company(),
            'vat_number' => fake()->numerify('###########'),
            'sdi_code' => strtoupper(fake()->bothify('???????')),
            'email' => fake()->companyEmail(),
            'phone' => fake()->numerify('0## #######'),
            'billing_address' => fake()->streetAddress(),
            'billing_city' => fake()->city(),
            'billing_postal_code' => fake()->numerify('#####'),
            'billing_province' => strtoupper(fake()->lexify('??')),
            'is_active' => true,
        ];
    }

    public function condominium(): static
    {
        return $this->state([
            'type' => ClientType::Condominium,
            'name' => 'Condominio '.fake()->unique()->streetName(),
            'vat_number' => null,
            'tax_code' => fake()->numerify('9##########'),
        ]);
    }

    public function archived(): static
    {
        return $this->state(['is_active' => false]);
    }
}
